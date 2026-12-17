<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Order\GetOrderConfirmationAction;
use App\Actions\Order\GetOrderShippingContactAction;
use App\Actions\Payment\DescribeOrderPaymentAction;
use Illuminate\Http\Response;

final class OrderConfirmationController
{
    public function __invoke(string $number, GetOrderConfirmationAction $action, DescribeOrderPaymentAction $describe): Response
    {
        $order = $action->execute($number);

        return response()->view('store.order-confirmation', [
            'order' => $order,
            'state' => $describe->execute($order),
            'shippingContactUrl' => app(GetOrderShippingContactAction::class)->execute($order),
        ])->header('Cache-Control', 'private, no-store');
    }
}
