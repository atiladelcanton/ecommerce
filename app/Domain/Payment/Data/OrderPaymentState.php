<?php

declare(strict_types=1);

namespace App\Domain\Payment\Data;

use App\Domain\Payment\Enums\PaymentStatus;
use Carbon\CarbonInterface;

final readonly class OrderPaymentState
{
    public function __construct(
        public PaymentStatus $status,
        public string $statusLabel,
        public bool $canPay,
        public ?string $message = null,
        public string $messageLevel = 'info',
        public int $totalCents = 0,
        public int $amountDueCents = 0,
        public ?string $methodLabel = null,
        public ?CarbonInterface $expiresAt = null,
        public ?string $providerLabel = null,
        public ?string $reusableUrl = null,
        public bool $needsReview = false,
        public bool $isDemo = false,
    ) {}
}
