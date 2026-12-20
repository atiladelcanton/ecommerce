<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AnalyticsCampaign extends Model
{
    protected $fillable = ['name', 'description', 'identifier', 'starts_at', 'ends_at', 'status'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function links(): HasMany
    {
        return $this->hasMany(AnalyticsCampaignLink::class, 'campaign_id');
    }
}
