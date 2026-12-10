<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums;

enum ProductAvailability: string
{
    case IMMEDIATE = 'immediate';
    case ON_DEMAND = 'on_demand';
    case UNAVAILABLE = 'unavailable';
    case COMING_SOON = 'coming_soon';

    public function label(): string
    {
        return match ($this) {
            self::IMMEDIATE => 'Disponibilidade imediata',
            self::ON_DEMAND => 'Sob encomenda',
            self::UNAVAILABLE => 'Indisponível',
            self::COMING_SOON => 'Em breve',
        };
    }

    public function isPurchasable(): bool
    {
        return in_array($this, [self::IMMEDIATE, self::ON_DEMAND], true);
    }
}
