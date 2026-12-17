<?php

declare(strict_types=1);

namespace App\Domain\Payment\Models;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Payment extends Model
{
    public const ASYNC_TIMEOUT_REVIEW_REASON = 'Checkout passou do prazo esperado sem webhook: verificar no Asaas. Reserva mantida.';

    public const CANCEL_REQUESTED_REVIEW_REASON = 'Cancelamento solicitado ao Asaas; aguarde o webhook de confirmação. Reserva mantida.';

    protected $fillable = [
        'order_id',
        'gateway',
        'external_id',
        'provider_payment_id',
        'status',
        'amount_cents',
        'is_demo',
        'payment_integration_id',
        'environment',
        'idempotency_key',
        'checkout_url',
        'provider_status',
        'status_detail',
        'expires_at',
        'last_checked_at',
        'needs_review',
        'review_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_cents' => 'integer',
            'is_demo' => 'boolean',
            'expires_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'needs_review' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isCancellableAsaasExpired(): bool
    {
        return $this->gateway === 'asaas'
            && $this->status === PaymentStatus::PENDING
            && is_string($this->external_id)
            && preg_match('/^[A-Za-z0-9_-]{12,100}$/', $this->external_id) === 1
            && ! str_starts_with($this->external_id, 'initiating-')
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function isRecoverableReview(): bool
    {
        return $this->needs_review
            && $this->review_reason === self::ASYNC_TIMEOUT_REVIEW_REASON
            && $this->isCancellableAsaasExpired();
    }
}
