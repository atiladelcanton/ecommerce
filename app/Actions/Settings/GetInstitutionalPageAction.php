<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Domain\Settings\Models\InstitutionalPage;

final class GetInstitutionalPageAction
{
    public function execute(string $key): ?InstitutionalPage
    {
        return InstitutionalPage::query()->where('key', $key)->first();
    }
}
