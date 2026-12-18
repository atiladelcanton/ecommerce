<?php

declare(strict_types=1);

namespace App\Actions\Settings\Storefront;

use App\Domain\Settings\Models\StoreSetting;
use App\Support\Storefront\StorefrontContact;

final class GetContactPageDataAction
{
    public function execute(): array
    {
        $settings = StoreSetting::query()->find(StoreSetting::MAIN_ID);
        $contact = StorefrontContact::from($settings);

        return [
            'settings' => $settings,
            'contact' => $contact,
            'phoneUrl' => $contact->phoneUrl(),
            'whatsappUrl' => $contact->whatsappUrl(),
            'addressLines' => $contact->addressLines(),
            'hasContactChannels' => $contact->hasChannels(),
        ];
    }
}
