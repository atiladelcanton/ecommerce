<?php

declare(strict_types=1);

namespace App\Domain\Payment\Data;

final readonly class PaymentAvailability
{
    /** @param list<array{key: string, label: string}> $methods */
    public function __construct(
        public bool $available,
        public bool $demo,
        public ?string $gateway,
        public array $methods = [],
        public ?string $unavailableReason = null,
    ) {}

    public static function unavailable(string $reason): self
    {
        return new self(false, false, null, [], $reason);
    }

    public static function demo(): self
    {
        return new self(true, true, 'fake', [['key' => 'demo', 'label' => 'Pagamento simulado']]);
    }

    /** @return array{available: bool, demo: bool, gateway: ?string, methods: list<array{key: string, label: string}>, unavailableReason: ?string} */
    public function toArray(): array
    {
        return [
            'available' => $this->available,
            'demo' => $this->demo,
            'gateway' => $this->gateway,
            'methods' => $this->methods,
            'unavailableReason' => $this->unavailableReason,
        ];
    }
}
