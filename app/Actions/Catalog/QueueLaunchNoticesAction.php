<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Storefront\GetProductPurchaseDataAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Catalog\Models\LaunchInterest;
use App\Domain\Catalog\Models\Product;
use App\Jobs\SendLaunchNotice;
use Illuminate\Validation\ValidationException;

final class QueueLaunchNoticesAction
{
    public function execute(int $productId): void
    {
        abort_unless(AdminPermissions::check(AdminPermissions::CATALOG_LAUNCH_INTERESTS), 403);
        if (! self::available(Product::query()->find($productId))) {
            throw ValidationException::withMessages(['product_id' => 'O produto ainda não está disponível para compra.']);
        }

        LaunchInterest::query()->where('product_id', $productId)->whereNull('cancelled_at')
            ->whereIn('status', ['pending', 'failed'])->select('id', 'attempts')->chunkById(100, function ($interests): void {
                foreach ($interests as $interest) {
                    SendLaunchNotice::dispatch($interest->id, (int) $interest->attempts)->afterCommit();
                }
            });
    }

    public static function available(?Product $product): bool
    {
        if (! $product?->is_active) {
            return false;
        }

        $purchase = app(GetProductPurchaseDataAction::class)->execute($product);

        return $product->availability->isPurchasable() && ($purchase['canPurchase'] || $purchase['offers']->isNotEmpty());
    }
}
