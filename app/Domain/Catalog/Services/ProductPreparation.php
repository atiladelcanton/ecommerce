<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Services;

use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\Product;
use App\Domain\Settings\Models\StoreSetting;

final readonly class ProductPreparation
{
    public const RULES = ['nullable', 'integer', 'between:0,365'];

    public const MISSING = 'Este produto sob encomenda ainda não tem prazo de preparação válido.';

    public function __construct(public ?int $defaultDays) {}

    public static function current(): self
    {
        return new self(StoreSetting::query()->find(StoreSetting::MAIN_ID)?->preparation_days);
    }

    public function days(Product $product): ?int
    {
        return $product->availability === ProductAvailability::PREORDER ? null : ($product->preparation_days ?? $this->defaultDays);
    }

    public function allows(Product $product): bool
    {
        $days = $this->days($product);

        return $product->availability !== ProductAvailability::ON_DEMAND || ($days > 0 && $days <= 365);
    }
}
