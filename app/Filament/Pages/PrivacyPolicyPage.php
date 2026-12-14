<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Settings\Models\InstitutionalPage;
use App\Filament\Support\InstitutionalPageEditor;

final class PrivacyPolicyPage extends InstitutionalPageEditor
{
    protected static ?string $title = 'Política de privacidade';

    protected static ?string $navigationLabel = 'Política de privacidade';

    protected static ?string $slug = 'conteudo/politica-de-privacidade';

    protected static ?int $navigationSort = 3;

    protected static function pageKey(): string
    {
        return InstitutionalPage::KEY_PRIVACY;
    }

    protected static function publicRouteName(): string
    {
        return 'store.privacy';
    }

    protected function defaultData(): array
    {
        return [
            'title' => 'Política de privacidade',
            'content' => null,
            'seo_title' => null,
            'seo_description' => null,
        ];
    }
}
