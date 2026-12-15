<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObjects;

final class AnalyticsFilters
{
    public function __construct(
        public readonly ?string $source = null,
        public readonly ?string $medium = null,
        public readonly ?string $campaign = null,
        public readonly ?string $country = null,
        public readonly ?string $region = null,
        public readonly ?string $city = null,
        public readonly ?string $device = null,
        public readonly ?string $browser = null,
        public readonly ?int $productId = null,
        public readonly ?int $categoryId = null,
        public readonly ?string $eventName = null,
    ) {}

    /** @param array<string, mixed> $input */
    public static function fromArray(array $input): self
    {
        $clean = static function (mixed $value): ?string {
            if (! is_scalar($value)) {
                return null;
            }
            $value = trim((string) $value);

            return $value === '' ? null : mb_substr($value, 0, 120);
        };
        $integer = static function (mixed $value): ?int {
            if (! is_scalar($value) || ! preg_match('/\A\d{1,19}\z/D', (string) $value)) {
                return null;
            }
            $integer = (int) $value;

            return $integer > 0 ? $integer : null;
        };

        return new self(
            source: $clean($input['source'] ?? null),
            medium: $clean($input['medium'] ?? null),
            campaign: $clean($input['campaign'] ?? null),
            country: $clean($input['country'] ?? null),
            region: $clean($input['region'] ?? null),
            city: $clean($input['city'] ?? null),
            device: $clean($input['device'] ?? null),
            browser: $clean($input['browser'] ?? null),
            productId: $integer($input['productId'] ?? null),
            categoryId: $integer($input['categoryId'] ?? null),
            eventName: $clean($input['eventName'] ?? null),
        );
    }

    public function hasDimensionFilters(): bool
    {
        return $this->source !== null || $this->medium !== null || $this->campaign !== null
            || $this->country !== null || $this->region !== null || $this->city !== null
            || $this->device !== null || $this->browser !== null;
    }

    public function hasEventFilters(): bool
    {
        return $this->productId !== null || $this->categoryId !== null || $this->eventName !== null;
    }

    /** @return array<string, string|int|null> */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'medium' => $this->medium,
            'campaign' => $this->campaign,
            'country' => $this->country,
            'region' => $this->region,
            'city' => $this->city,
            'device' => $this->device,
            'browser' => $this->browser,
            'productId' => $this->productId,
            'categoryId' => $this->categoryId,
            'eventName' => $this->eventName,
        ];
    }
}
