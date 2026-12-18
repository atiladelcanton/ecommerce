<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Storefront;

use App\Domain\Catalog\Models\Category;
use App\Domain\Settings\Models\StoreSetting;
use App\Support\Storefront\StoreBrand;
use App\Support\Storefront\StorefrontContact;

final class GetStoreContextAction
{
    public function execute(): array
    {
        $settings = StoreSetting::query()->find(StoreSetting::MAIN_ID);
        $contact = StorefrontContact::from($settings);

        return [
            'settings' => $settings,
            'contact' => $contact,
            'storeName' => StoreBrand::name($settings),
            'whatsappUrl' => $contact->whatsappUrl(),
            'navigationCategories' => Category::active()->ordered()->get(['id', 'name', 'slug']),
        ];
    }
}
