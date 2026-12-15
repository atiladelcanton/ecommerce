<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AnalyticsOrderAttribution extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'order_id';

    protected $guarded = [];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AnalyticsSession::class, 'session_id');
    }
}
