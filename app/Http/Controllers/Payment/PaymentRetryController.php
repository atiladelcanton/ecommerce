<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\Actions\Order\AuthorizeOrderAccessAction;
use App\Actions\Payment\ResumeOrderPaymentAction;
use App\Domain\Order\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

final class PaymentRetryController
{
    public function __invoke(
        string $number,
        ResumeOrderPaymentAction $action,
        AuthorizeOrderAccessAction $authorize,
    ): RedirectResponse {
        $order = Order::query()->where('number', $number)->firstOrFail();
        $authorize->execute($order);

        try {
            $result = $action->execute($order);
        } catch (ValidationException $exception) {
            return redirect()->route('store.order.payment-status', ['number' => $order->number])
                ->withErrors($exception->errors());
        }

        if ($result->redirectUrl !== null) {
            return redirect()->away($result->redirectUrl);
        }

        return redirect()->route('store.order.payment-status', ['number' => $order->number])
            ->with('payment_notice', $result->message)
            ->with('payment_notice_level', $result->level);
    }
}
