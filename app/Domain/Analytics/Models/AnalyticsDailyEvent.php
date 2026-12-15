<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

final class AnalyticsDailyEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'occurred_at' => 'immutable_datetime',
            'consolidated_at' => 'immutable_datetime',
            'quantity' => 'integer',
            'value_cents' => 'integer',
        ];
    }
}
