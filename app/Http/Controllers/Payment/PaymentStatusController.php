<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\Actions\Order\AuthorizeOrderAccessAction;
use App\Actions\Payment\DescribeOrderPaymentAction;
use App\Domain\Order\Models\Order;
use Illuminate\Http\Response;

final class PaymentStatusController
{
    public function __invoke(string $number, AuthorizeOrderAccessAction $authorize, DescribeOrderPaymentAction $describe): Response
    {
        $order = Order::query()->with('payments')->where('number', $number)->firstOrFail();
        $authorize->execute($order);

        return response()->view('store.payment-status', [
            'order' => $order,
            'state' => $describe->execute($order),
        ])->header('Cache-Control', 'private, no-store');
    }
}
