<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Payment\ReconcileAsaasPaymentAction;
use App\Actions\Payment\ReconcilePendingPaymentsAction;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Data\AsaasPaymentInspection;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Support\BrazilianMoney;
use Illuminate\Console\Command;

/**
 * Read-only remote verification (optionally applying the existing approval rules)
 * for Asaas payments of a specific order. It never creates a new charge.
 */
final class ReconcileAsaasPaymentCommand extends Command
{
    protected $signature = 'saba:payments:reconcile
        {order? : Número do pedido (ex.: SABA-000001)}
        {--payment= : ID local de um pagamento específico}
        {--all-pending : Concilia em lote os pagamentos pendentes elegíveis}
        {--limit=25 : Máximo de pagamentos no modo em lote}
        {--dry-run : Apenas consulta o Asaas e mostra o que seria feito, sem alterar dados locais}';

    protected $description = 'Concilia pagamentos Asaas com o provedor sem criar nova cobrança';

    public function handle(ReconcileAsaasPaymentAction $reconcile, ReconcilePendingPaymentsAction $pending): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($this->option('all-pending')) {
            return $this->reconcileAllPending($reconcile, $pending, $dryRun);
        }

        $number = $this->argument('order');
        $paymentId = $this->option('payment');
        if (! is_string($number) || $number === '') {
            $this->error('Informe o número do pedido ou use --all-pending.');

            return self::FAILURE;
        }

        $order = Order::query()->where('number', $number)->first();
        if ($order === null) {
            $this->error('Pedido não encontrado: '.$number);

            return self::FAILURE;
        }

        if ($paymentId !== null && $paymentId !== '') {
            $payment = Payment::query()->where('gateway', 'asaas')->where('order_id', $order->id)->find((int) $paymentId);
            if ($payment === null) {
                $this->error('Pagamento Asaas não encontrado neste pedido: '.$paymentId);

                return self::FAILURE;
            }
            $payments = collect([$payment]);
        } else {
            $payments = $order->payments()->where('gateway', 'asaas')->orderBy('id')->get();
        }

        if ($payments->isEmpty()) {
            $this->warn('Nenhum pagamento Asaas encontrado para o pedido '.$order->number.'.');

            return self::SUCCESS;
        }

        $this->line(($dryRun ? '[SIMULAÇÃO] ' : '').'Pedido '.$order->number.' — '.$payments->count().' pagamento(s) Asaas.');
        $this->newLine();

        $rows = [];
        foreach ($payments as $payment) {
            $before = $payment->status;
            $inspection = $dryRun ? $reconcile->inspect($payment) : $reconcile->execute($payment);
            $payment->refresh();
            $rows[] = [
                $payment->id,
                $payment->external_id,
                $before->value.' → '.$payment->status->value,
                $inspection->providerStatus ?? $inspection->state,
                $inspection->amountCents !== null ? BrazilianMoney::display($inspection->amountCents) : '—',
                $inspection->providerPaymentId ?? '—',
                $this->describe($inspection),
                $payment->needs_review ? 'Revisão: '.mb_strimwidth((string) $payment->review_reason, 0, 70, '…') : 'OK',
            ];
        }

        $this->table(
            ['Pagamento', 'Checkout', 'Status local', 'Remoto', 'Valor', 'Cobrança', 'Ação', 'Resultado'],
            $rows,
        );

        if ($dryRun) {
            $this->warn('Simulação concluída: nenhum dado local foi alterado.');
        }

        return self::SUCCESS;
    }

    private function reconcileAllPending(
        ReconcileAsaasPaymentAction $reconcile,
        ReconcilePendingPaymentsAction $pending,
        bool $dryRun,
    ): int {
        $limit = max(1, (int) $this->option('limit'));

        if (! $dryRun) {
            $count = $pending->execute($limit);
            $this->info($count.' pagamento(s) pendente(s) verificado(s).');

            return self::SUCCESS;
        }

        $payments = Payment::query()->where('gateway', 'asaas')
            ->where('status', PaymentStatus::PENDING->value)
            ->where(function ($query): void {
                $query->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subMinutes(5));
            })->orderBy('last_checked_at')->orderBy('id')->limit($limit)->get();

        if ($payments->isEmpty()) {
            $this->info('Nenhum pagamento Asaas pendente elegível para conciliação.');

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($payments as $payment) {
            $inspection = $reconcile->inspect($payment);
            $rows[] = [
                $payment->id,
                $payment->order?->number ?? '—',
                $payment->external_id,
                $inspection->providerStatus ?? $inspection->state,
                $this->describe($inspection),
            ];
        }
        $this->table(['Pagamento', 'Pedido', 'Checkout', 'Remoto', 'Ação'], $rows);
        $this->warn('Simulação concluída: nenhum dado local foi alterado.');

        return self::SUCCESS;
    }

    private function describe(AsaasPaymentInspection $inspection): string
    {
        return match ($inspection->state) {
            AsaasPaymentInspection::PAID => 'Aprovar pagamento e consumir reservas',
            AsaasPaymentInspection::REFUNDED => 'Sinalizar revisão de estorno/contestação',
            AsaasPaymentInspection::MULTIPLE => 'Sinalizar revisão: múltiplas cobranças',
            AsaasPaymentInspection::MISMATCH => 'Sinalizar revisão: divergência de identidade/valor',
            AsaasPaymentInspection::PENDING => 'Manter pendente (status remoto '.($inspection->providerStatus ?? 'desconhecido').')',
            AsaasPaymentInspection::NOT_FOUND => 'Sem cobrança localizada no Asaas',
            AsaasPaymentInspection::INITIATING => 'Sinalizar revisão: criação inconclusiva',
            AsaasPaymentInspection::UNAVAILABLE => 'Integração Asaas indisponível',
            AsaasPaymentInspection::ERROR, AsaasPaymentInspection::INVALID_RESPONSE => 'Falha na consulta; manter reserva',
            AsaasPaymentInspection::NOT_APPLICABLE => 'Nada a conciliar (não pendente)',
            default => $inspection->state,
        };
    }
}
