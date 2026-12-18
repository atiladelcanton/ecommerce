<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Shipping\Contracts\ShipmentLabelProvider;
use App\Domain\Shipping\Contracts\ShipmentProvider;
use App\Domain\Shipping\Contracts\ShippingProvider;
use App\Domain\Shipping\Data\ShipmentCreateRequest;
use App\Domain\Shipping\Data\ShipmentCreateResult;
use App\Domain\Shipping\Data\ShipmentLabelFile;
use App\Domain\Shipping\Data\ShipmentTrackingResult;
use App\Domain\Shipping\Data\ShippingQuoteRequest;
use RuntimeException;

final class UnexpectedShippingFailureProvider implements ShipmentLabelProvider, ShipmentProvider, ShippingProvider
{
    public static int $purchaseCalls = 0;

    public function key(): string
    {
        return 'melhor_envio';
    }

    public function quote(ShippingQuoteRequest $request): array
    {
        return [];
    }

    public function createCart(ShipmentCreateRequest $request): ShipmentCreateResult
    {
        return new ShipmentCreateResult('external-unexpected', 1461, metadata: ['protocol' => 'TEST']);
    }

    public function inspect(string $externalId): ShipmentTrackingResult
    {
        return new ShipmentTrackingResult('pending');
    }

    public function purchase(string $externalId): void
    {
        self::$purchaseCalls++;

        throw new RuntimeException('Falha local inesperada após a requisição de compra.');
    }

    public function generateLabel(string $externalId): void {}

    public function downloadLabel(string $externalId, string $format): ShipmentLabelFile
    {
        throw new RuntimeException('Not used in this test fixture.');
    }

    public function printLabel(string $externalId, string $format = 'pdf'): string
    {
        return '';
    }

    public function previewLabel(string $externalId): string
    {
        return '';
    }

    public function canCancel(string $externalId): bool
    {
        return false;
    }

    public function cancel(string $externalId, string $reason): void {}
}
