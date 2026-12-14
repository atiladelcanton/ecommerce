<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ResolvePreorderPaymentAction
{
    public function __construct(private readonly HandleApprovedPaymentAction $approval) {}

    public function retryCapacity(Order $order): Order
    {
        $actor = $this->authorize();

        return DB::transaction(function () use ($order, $actor): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::PENDING || $locked->preorder_review_payment_id === null) {
                throw ValidationException::withMessages(['payment' => 'Só é possível tentar novamente em pré-venda recebida com pagamento em revisão.']);
            }
            $payment = $this->lockPayment($locked);

            // PAID must pass the same fulfillment guard as every other transition.
            // This provisional clear is rolled back if any part of approval fails.
            $locked->preorder_review_payment_id = null;
            $locked->save();
            $resolved = $this->approval->execute($locked, $payment, $actor->id);
            $payment->update(['needs_review' => false, 'review_reason' => null]);
            DB::afterCommit(fn () => Log::info('Preorder capacity recovered after payment review.', [
                'order_id' => $locked->id, 'payment_id' => $payment->id, 'actor_id' => $actor->id,
            ]));

            return $resolved;
        }, 3);
    }

    public function recordExternalResolution(Order $order, string $reference, string $reason): Order
    {
        $actor = $this->authorize();
        $data = validator(['reference' => trim($reference), 'reason' => trim($reason)], [
            'reference' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reference.required' => 'Informe a referência da resolução externa.',
            'reference.max' => 'A referência deve ter no máximo 255 caracteres.',
            'reason.required' => 'Informe o motivo da resolução externa.',
            'reason.max' => 'O motivo deve ter no máximo 1.000 caracteres.',
        ])->validate();

        return DB::transaction(function () use ($order, $actor, $data): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::CANCELLED) {
                throw ValidationException::withMessages(['payment' => 'Cancele o pedido antes de registrar a resolução financeira externa.']);
            }
            $payment = $this->lockPayment($locked);
            if ($locked->shipped_at || $locked->delivered_at || $locked->shipments()->where(fn ($query) => $query
                ->whereIn('status', [ShipmentStatus::POSTED->value, ShipmentStatus::DELIVERED->value, ShipmentStatus::UNDELIVERED->value])
                ->orWhereNotNull('posted_at')->orWhereNotNull('delivered_at'))->exists()) {
                throw ValidationException::withMessages(['payment' => 'Já houve expedição. Não é possível liberar capacidade por este fluxo.']);
            }

            $locked->preorder_financial_resolved_at = now();
            $locked->preorder_financial_resolution = [...$data, 'user_id' => $actor->id, 'payment_id' => $payment->id];
            $locked->preorder_review_payment_id = null;
            $locked->save();
            app(ManageOrderInventoryAction::class)->cancel($locked);
            $payment->update(['needs_review' => false, 'review_reason' => null]);

            // The customer timeline renders status-history descriptions verbatim.
            DB::afterCommit(fn () => Log::info('External preorder financial resolution recorded.', [
                'order_id' => $locked->id, 'payment_id' => $payment->id, 'actor_id' => $actor->id,
                'reference' => $data['reference'], 'reason' => $data['reason'],
            ]));

            return $locked->refresh();
        }, 3);
    }

    private function authorize(): User
    {
        $actor = auth('web')->user();
        abort_unless($actor instanceof User && AdminPermissions::allowed($actor, AdminPermissions::SETTINGS_PAYMENTS), 403);

        return $actor;
    }

    private function lockPayment(Order $order): Payment
    {
        if (! $order->hasPreorder() || $order->payment_status !== PaymentStatus::APPROVED || $order->preorder_financial_resolved_at !== null) {
            throw ValidationException::withMessages(['payment' => 'Este pedido não tem um pagamento de pré-venda a resolver.']);
        }

        $payments = $order->payments()->lockForUpdate()->get();
        $payment = $order->preorder_review_payment_id === null
            ? $payments->firstWhere('status', PaymentStatus::APPROVED)
            : $payments->firstWhere('id', $order->preorder_review_payment_id);
        if ($payment?->status !== PaymentStatus::APPROVED) {
            throw ValidationException::withMessages(['payment' => 'Não foi localizado o pagamento aprovado desta pré-venda.']);
        }
        if ($payments->contains(fn (Payment $other) => $other->id !== $payment->id
            && ($other->needs_review || in_array($other->status, [PaymentStatus::PENDING, PaymentStatus::APPROVED], true)))) {
            throw ValidationException::withMessages(['payment' => 'Há outra cobrança aprovada, pendente ou em revisão. Concilie as cobranças antes de continuar.']);
        }

        return $payment;
    }
}
