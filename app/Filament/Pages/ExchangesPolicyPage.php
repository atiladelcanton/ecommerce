<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Settings\Models\InstitutionalPage;
use App\Filament\Support\InstitutionalPageEditor;

final class ExchangesPolicyPage extends InstitutionalPageEditor
{
    protected static ?string $title = 'Política de trocas e devoluções';

    protected static ?string $navigationLabel = 'Política de trocas e devoluções';

    protected static ?string $slug = 'conteudo/politica-de-trocas-e-devolucoes';

    protected static ?int $navigationSort = 2;

    protected static function pageKey(): string
    {
        return InstitutionalPage::KEY_EXCHANGES;
    }

    protected static function publicRouteName(): string
    {
        return 'store.exchanges';
    }

    protected function defaultData(): array
    {
        return [
            'title' => 'Política de trocas e devoluções',
            'content' => null,
            'seo_title' => null,
            'seo_description' => null,
        ];
    }
}
