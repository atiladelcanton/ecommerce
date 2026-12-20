<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Domain\Analytics\Models\AnalyticsCampaign;
use Illuminate\Support\Str;

final class SaveAnalyticsCampaignAction
{
    public function execute(array $data, ?AnalyticsCampaign $campaign = null): AnalyticsCampaign
    {
        $name = trim((string) $data['name']);
        $campaign ??= new AnalyticsCampaign;
        $campaign->fill([
            'name' => $name,
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            // Identifier is created once and remains stable when the display name changes.
            'identifier' => $campaign->exists ? $campaign->identifier : $this->uniqueIdentifier($name),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'status' => $data['status'] ?? 'active',
        ])->save();

        return $campaign->refresh();
    }

    private function uniqueIdentifier(string $name): string
    {
        $base = Str::slug($name) ?: 'campanha';
        $base = trim((string) preg_replace('/[0-9]{8,}/', '', $base), '-');
        $base = $base !== '' ? $base : 'campanha';
        $base = Str::limit($base, 62, '');
        $identifier = $base;
        $suffix = 2;
        while (AnalyticsCampaign::query()->where('identifier', $identifier)->exists()) {
            $identifier = Str::limit($base, 76 - strlen((string) $suffix), '').'-'.$suffix++;
        }

        return $identifier;
    }
}
