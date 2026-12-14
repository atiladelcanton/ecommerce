<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Domain\Settings\Models\StoreSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class UpdateCookieConsentSettingsAction
{
    public function execute(array $data): StoreSetting
    {
        foreach (['cookie_notice_title', 'cookie_notice_message', 'cookie_notice_categories'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]) ?: null;
            }
        }

        $validated = Validator::make($data, [
            'cookie_notice_title' => ['nullable', 'string', 'max:255'],
            'cookie_notice_message' => ['nullable', 'string', 'max:3000'],
            'cookie_notice_categories' => ['nullable', 'string', 'max:3000'],
        ], [
            'max' => 'O campo :attribute deve ter no máximo :max caracteres.',
        ], [
            'cookie_notice_title' => 'título do aviso',
            'cookie_notice_message' => 'mensagem informativa',
            'cookie_notice_categories' => 'informações das categorias',
        ])->validate();

        return DB::transaction(function () use ($validated): StoreSetting {
            $fallbackName = trim((string) config('app.name')) ?: 'Minha loja';
            $created = StoreSetting::query()->firstOrCreate(
                ['id' => StoreSetting::MAIN_ID],
                ['store_name' => $fallbackName],
            );
            $created = $created->wasRecentlyCreated;

            $settings = StoreSetting::query()->lockForUpdate()->findOrFail(StoreSetting::MAIN_ID);

            $changed = false;
            foreach (array_keys($validated) as $field) {
                if ($settings->{$field} !== ($validated[$field] ?? null)) {
                    $changed = true;
                    break;
                }
            }

            if ($changed && ! $created) {
                $validated['cookie_consent_version'] = max(1, (int) $settings->cookie_consent_version) + 1;
            }

            $settings->update($validated);

            return $settings->refresh();
        }, attempts: 3);
    }
}
