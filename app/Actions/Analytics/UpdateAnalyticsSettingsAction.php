<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Domain\Settings\Models\StoreSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class UpdateAnalyticsSettingsAction
{
    public function execute(array $data): StoreSetting
    {
        $validated = Validator::make($data, [
            'analytics_enabled' => ['required', 'boolean'],
            'analytics_exclude_admins' => ['required', 'boolean'],
            'analytics_exclude_bots' => ['required', 'boolean'],
            'analytics_retention_days' => ['required', 'integer', 'between:30,365'],
            'analytics_consolidated_retention_months' => ['required', 'integer', 'between:6,36'],
            'options' => ['sometimes', 'array:geolocation_provider,monitor_engagement,session_minutes,flush_seconds,batch_size,heartbeat_seconds,abandonment_hours'],
            'options.geolocation_provider' => ['required_with:options', 'in:none,cloudflare'],
            'options.monitor_engagement' => ['required_with:options', 'boolean'],
            'options.session_minutes' => ['required_with:options', 'integer', 'between:5,120'],
            'options.flush_seconds' => ['required_with:options', 'integer', 'between:5,60'],
            'options.batch_size' => ['required_with:options', 'integer', 'between:1,20'],
            'options.heartbeat_seconds' => ['required_with:options', 'integer', 'between:15,90'],
            'options.abandonment_hours' => ['required_with:options', 'integer', 'between:1,168'],
        ], [
            'analytics_retention_days.between' => 'A retenção de eventos deve ficar entre 30 e 365 dias.',
            'analytics_consolidated_retention_months.between' => 'O histórico consolidado deve ficar entre 6 e 36 meses.',
        ])->validate();

        if (! config('analytics.enabled') && $validated['analytics_enabled']) {
            $validated['analytics_enabled'] = false;
        }
        if (isset($validated['options'])) {
            $validated['analytics_options'] = Arr::pull($validated, 'options');
            if (config('analytics.geolocation_provider') !== 'cloudflare') {
                $validated['analytics_options']['geolocation_provider'] = 'none';
            }
        }

        return DB::transaction(function () use ($validated): StoreSetting {
            $fallbackName = trim((string) config('app.name')) ?: 'Minha loja';
            StoreSetting::query()->firstOrCreate(
                ['id' => StoreSetting::MAIN_ID],
                ['store_name' => $fallbackName],
            );
            $settings = StoreSetting::query()->lockForUpdate()->findOrFail(StoreSetting::MAIN_ID);
            $settings->update($validated);

            return $settings->refresh();
        }, 3);
    }
}
