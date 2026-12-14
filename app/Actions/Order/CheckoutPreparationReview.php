<?php

declare(strict_types=1);

namespace App\Actions\Order;

final class CheckoutPreparationReview
{
    public static function fingerprint(array $cart): string
    {
        $conditions = [];
        foreach ($cart['items'] as $key => $line) {
            $conditions[$key] = [$line['product']->availability->value, $line['preparationDays'] ?? null, $line['preorderDispatchOn'] ?? null];
        }
        ksort($conditions);

        return hash('sha256', json_encode($conditions, JSON_THROW_ON_ERROR));
    }
}
