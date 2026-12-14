<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class LaunchInterest extends Model
{
    public const NOTICE_VERSION = 'launch-v1';

    public const CONSENT_TEXT = 'Quero receber um e-mail quando este produto estiver disponível para compra.';

    public const STATUSES = [
        'pending' => 'Pendente', 'sending' => 'Em processamento', 'sent' => 'Aceito pelo transporte',
        'failed' => 'Falhou', 'cancelled' => 'Cancelado',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function cancel(): void
    {
        self::query()->whereKey($this->id)->whereNull('cancelled_at')
            ->update(['cancelled_at' => now(), 'status' => 'cancelled']);
    }
}
