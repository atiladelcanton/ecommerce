<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Exceptions;

use App\Domain\Shipping\Enums\ShippingFailureReason;
use RuntimeException;

final class ShippingProviderFailed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $uncertain = false,
        public readonly ShippingFailureReason $reason = ShippingFailureReason::Unknown,
        public readonly ?int $httpStatus = null,
        public readonly ?string $requestId = null,
        public readonly ?int $availableBalanceCents = null,
        public readonly ?int $requiredCents = null,
        public readonly ?string $providerMessage = null,
    ) {
        parent::__construct($message);
    }

    public function isInsufficientBalance(): bool
    {
        return $this->reason === ShippingFailureReason::InsufficientBalance;
    }

    public function missingBalanceCents(): ?int
    {
        if ($this->availableBalanceCents === null || $this->requiredCents === null) {
            return null;
        }

        return max(0, $this->requiredCents - $this->availableBalanceCents);
    }
}
