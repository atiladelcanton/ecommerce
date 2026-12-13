<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Settings\Models\InstitutionalPage;
use App\Filament\Support\InstitutionalPageEditor;

final class AboutPage extends InstitutionalPageEditor
{
    protected static ?string $title = 'Quem somos';

    protected static ?string $navigationLabel = 'Quem somos';

    protected static ?string $slug = 'conteudo/quem-somos';

    protected static ?int $navigationSort = 1;

    protected static function pageKey(): string
    {
        return InstitutionalPage::KEY_ABOUT;
    }

    protected static function publicRouteName(): string
    {
        return 'store.about';
    }

    protected function defaultData(): array
    {
        $about = config('storefront.about', []);
        $introduction = trim((string) ($about['introduction'] ?? ''));
        $content = $introduction !== '' ? '<p>'.e($introduction).'</p>' : '';

        foreach ((array) ($about['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $sectionTitle = trim((string) ($section['title'] ?? ''));
            $sectionText = trim((string) ($section['text'] ?? ''));

            if ($sectionTitle !== '') {
                $content .= '<h2>'.e($sectionTitle).'</h2>';
            }
            if ($sectionText !== '') {
                $content .= '<p>'.e($sectionText).'</p>';
            }
        }

        return [
            'title' => trim((string) ($about['title'] ?? '')) ?: 'Quem Somos',
            'content' => $content !== '' ? $content : null,
            'seo_title' => null,
            'seo_description' => null,
        ];
    }
}
