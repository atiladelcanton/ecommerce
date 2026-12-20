<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AnalyticsCampaignLink extends Model
{
    protected $fillable = ['campaign_id', 'label', 'destination_url', 'link_hash', 'utm_source', 'utm_medium', 'utm_content', 'status'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AnalyticsCampaign::class, 'campaign_id');
    }

    public function getUrlAttribute(): string
    {
        return $this->destination_url;
    }
}
