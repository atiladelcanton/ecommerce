<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use Illuminate\Support\Facades\Log;

final class ReconcilePendingPaymentsAction
{
    public function execute(int $limit = 50): int
    {
        $count = 0;
        Payment::query()->whereIn('gateway', ['mercado_pago', 'asaas'])->where('status', PaymentStatus::PENDING->value)
            ->where(function ($query): void {
                $query->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subMinutes(5));
            })->orderBy('last_checked_at')->orderBy('id')->limit($limit)->get()->each(function (Payment $payment) use (&$count): void {
                try {
                    if ($payment->gateway === 'asaas') {
                        if (str_starts_with((string) $payment->external_id, 'initiating-')) {
                            $payment->update([
                                'needs_review' => true,
                                'review_reason' => 'Criação Asaas inconclusiva: verificar no Asaas antes de tentar novamente.',
                                'last_checked_at' => now(),
                            ]);
                        } else {
                            // Read-only remote lookup of GET /payments?checkoutSession=...
                            // Complements webhooks without creating another charge.
                            app(ReconcileAsaasPaymentAction::class)->execute($payment);
                            $payment->refresh();
                            if ($payment->status === PaymentStatus::PENDING
                                && $payment->expires_at?->addMinutes(20)->isPast()
                                && ! $payment->needs_review) {
                                // The local timer is NOT proof of financial expiration.
                                $payment->update(['needs_review' => true, 'review_reason' => Payment::ASYNC_TIMEOUT_REVIEW_REASON]);
                            }
                        }
                    } elseif (! str_starts_with((string) $payment->external_id, 'ORD')) {
                        // Legacy provider records require review; never replay an ambiguous create from cron.
                        $payment->update(['needs_review' => true,
                            'review_reason' => 'Criação de cobrança sem identificador remoto: conciliação manual necessária.',
                            'last_checked_at' => now()]);
                    } else {
                        app(ReconcileHostedPaymentAction::class)->execute($payment);
                    }
                    $count++;
                } catch (\Throwable $exception) {
                    Log::warning('Falha ao conciliar pagamento remoto.', ['payment_id' => $payment->id, 'exception' => $exception::class]);
                }
            });

        return $count;
    }
}
