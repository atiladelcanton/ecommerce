<?php

declare(strict_types=1);

namespace App\Domain\Payment\Data;

/**
 * Read-only result of querying Asaas for the charges of a hosted checkout.
 * It never implies a local state change; callers decide how to apply it.
 */
final readonly class AsaasPaymentInspection
{
    public const NOT_APPLICABLE = 'not_applicable';

    public const INITIATING = 'initiating';

    public const UNAVAILABLE = 'unavailable';

    public const ERROR = 'error';

    public const INVALID_RESPONSE = 'invalid_response';

    public const NOT_FOUND = 'not_found';

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const REFUNDED = 'refunded';

    public const MULTIPLE = 'multiple';

    public const MISMATCH = 'mismatch';

    public function __construct(
        public string $state,
        public ?string $providerStatus = null,
        public ?int $amountCents = null,
        public ?string $providerPaymentId = null,
        public ?string $message = null,
        public int $rowCount = 0,
    ) {}

    public static function make(
        string $state,
        ?string $providerStatus = null,
        ?int $amountCents = null,
        ?string $providerPaymentId = null,
        ?string $message = null,
        int $rowCount = 0,
    ): self {
        return new self($state, $providerStatus, $amountCents, $providerPaymentId, $message, $rowCount);
    }

    public function isPaid(): bool
    {
        return $this->state === self::PAID;
    }
}
