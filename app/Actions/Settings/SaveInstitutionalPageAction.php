<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Domain\Settings\Models\InstitutionalPage;
use App\Support\Catalog\ProductDescription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

final class SaveInstitutionalPageAction
{
    public function execute(string $key, array $data): InstitutionalPage
    {
        if (! in_array($key, InstitutionalPage::SUPPORTED_KEYS, true)) {
            throw new InvalidArgumentException('Página institucional não suportada.');
        }

        foreach (['title', 'seo_title', 'seo_description'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]) ?: null;
            }
        }

        // Reaproveita o sanitizador do catálogo/blog: remove scripts, eventos,
        // URLs perigosas e elementos embeds antes de persistir o HTML.
        $data['content'] = ProductDescription::html($data['content'] ?? null);
        if ($data['content'] === '') {
            $data['content'] = null;
        }

        $validated = Validator::make($data, [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => 'O campo :attribute é obrigatório.',
        ], [
            'title' => 'título público',
            'content' => 'conteúdo institucional',
            'seo_title' => 'título SEO',
            'seo_description' => 'descrição SEO',
        ])->validate();

        return DB::transaction(function () use ($key, $validated): InstitutionalPage {
            $page = InstitutionalPage::query()->where('key', $key)->lockForUpdate()->first();

            if ($page) {
                $page->update($validated);

                return $page->refresh();
            }

            return InstitutionalPage::query()->create(['key' => $key] + $validated)->refresh();
        }, attempts: 3);
    }
}
