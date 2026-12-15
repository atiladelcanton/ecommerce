<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Analytics\RecordOrderAnalytics;
use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Coupon\ManageCouponUsageAction;
use App\Actions\Order\TransitionOrderStatusAction;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class HandleApprovedPaymentAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
    ) {}

    public function execute(Order $order, Payment $payment, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $payment, $userId): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->order_id !== $lockedOrder->id) {
                throw ValidationException::withMessages(['payment' => 'O pagamento não pertence a este pedido.']);
            }
            if ($lockedOrder->total_cents === null || $lockedOrder->shipping_cents === null) {
                throw ValidationException::withMessages(['payment' => 'Defina o frete antes de aprovar o pagamento.']);
            }
            if ($lockedOrder->hasPreorder()) {
                if ($lockedOrder->status === OrderStatus::CANCELLED || $lockedOrder->preorder_review_payment_id !== null) {
                    throw ValidationException::withMessages(['payment' => 'Esta pré-venda está cancelada ou possui revisão financeira pendente.']);
                }
                if ($lockedPayment->amount_cents !== $lockedOrder->total_cents) {
                    throw ValidationException::withMessages(['payment' => 'O valor do pagamento não corresponde ao total da pré-venda.']);
                }
            }
            app(ManageOrderInventoryAction::class)->consume($lockedOrder);
            app(ManageCouponUsageAction::class)->consume($lockedOrder);
            if ($lockedPayment->status !== PaymentStatus::APPROVED) {
                $lockedPayment->update(['status' => PaymentStatus::APPROVED]);
            }
            if ($lockedOrder->payment_status !== PaymentStatus::APPROVED) {
                $lockedOrder->update(['payment_status' => PaymentStatus::APPROVED]);
            }

            if ($lockedOrder->status === OrderStatus::PENDING) {
                $lockedOrder = $this->transition->execute(
                    $lockedOrder,
                    OrderStatus::PAID,
                    userId: $userId,
                    description: $userId === null ? 'Pagamento aprovado automaticamente.' : 'Pagamento aprovado após revisão.',
                );
            }

            RecordOrderAnalytics::purchaseAfterCommit($lockedOrder->id);

            return $lockedOrder->refresh();
        }, 3);
    }

    /** Called by authoritative Asaas paths while holding the order and payment locks. */
    public function recordPreorderReview(Order $order, Payment $payment, string $reason): void
    {
        $payment->update(['status' => PaymentStatus::APPROVED, 'needs_review' => true, 'review_reason' => $reason]);
        $order->payment_status = PaymentStatus::APPROVED;
        $order->preorder_review_payment_id ??= $payment->id;
        $order->preorder_financial_resolved_at = null;
        $order->save();

        RecordOrderAnalytics::purchaseAfterCommit($order->id);

        DB::afterCommit(fn () => Log::warning('Preorder payment requires financial review.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'reason' => $reason,
        ]));
    }
}
