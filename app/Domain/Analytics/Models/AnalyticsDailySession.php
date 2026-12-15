<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

final class AnalyticsDailySession extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'started_at' => 'immutable_datetime',
            'consolidated_at' => 'immutable_datetime',
            'page_views_count' => 'integer',
            'engagement_ms' => 'integer',
            'is_bounce' => 'boolean',
            'is_engaged' => 'boolean',
        ];
    }
}
