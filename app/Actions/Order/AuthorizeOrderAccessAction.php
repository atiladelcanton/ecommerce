<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Domain\Order\Models\Order;

final class AuthorizeOrderAccessAction
{
    public function execute(Order $order): void
    {
        $authorized = auth('customer')->id() !== null && (int) auth('customer')->id() === (int) $order->customer_id;
        $authorized = $authorized || session('payment.return.orders.'.$order->id) === hash('sha256', (string) $order->checkout_token);
        $authorized = $authorized || hash_equals((string) $order->checkout_session_hash, hash('sha256', session()->getId()));

        abort_unless($authorized, 404);
    }
}
