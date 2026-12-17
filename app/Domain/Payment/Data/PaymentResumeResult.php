<?php

declare(strict_types=1);

namespace App\Domain\Payment\Data;

final readonly class PaymentResumeResult
{
    public function __construct(
        public ?string $redirectUrl = null,
        public ?string $message = null,
        public string $level = 'info',
    ) {}

    public static function redirect(string $url): self
    {
        return new self(redirectUrl: $url);
    }

    public static function notice(string $message, string $level = 'info'): self
    {
        return new self(message: $message, level: $level);
    }
}
