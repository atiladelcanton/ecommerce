<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Order\CreateInitialOrderAction;
use App\Actions\Order\GetCheckoutTokenAction;
use App\Actions\Shipping\PublishOrderShippingQuoteAction;
use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderShippingQuote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

abstract class PreorderTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['payments.default' => 'fake']);
        $this->freezeSecond();
    }

    protected function preorder(array $attributes = []): Product
    {
        return Product::factory()->create($attributes + [
            'availability' => ProductAvailability::PREORDER,
            'price' => 10000,
            'stock' => 0,
            'preorder_limit' => 2,
            'preorder_starts_at' => now()->subHour(),
            'preorder_ends_at' => now()->addHours(2),
            'preorder_dispatch_on' => today()->addWeek(),
        ]);
    }

    protected function requestQuote(): Order
    {
        return app(CreateInitialOrderAction::class)->requestShippingQuote($this->checkoutInput(), app(GetCheckoutTokenAction::class)->execute());
    }

    protected function publishQuote(Order $order, int $validHours = 72): OrderShippingQuote
    {
        return app(PublishOrderShippingQuoteAction::class)->execute($order, [
            'carrier_name' => 'Test Carrier',
            'service_name' => 'Road',
            'price_cents' => 2500,
            'estimated_days' => 4,
            'expires_at' => now()->addHours($validHours),
        ], User::factory()->create()->id);
    }

    protected function reservation(Order $order): InventoryReservation
    {
        return InventoryReservation::query()->whereIn('order_item_id', $order->items()->select('id'))->sole();
    }

    protected function checkoutInput(): array
    {
        return [
            'name' => 'Cliente Teste', 'email' => 'cliente@example.test', 'phone' => '11999999999',
            'document' => '52998224725', 'postal_code' => '13077001', 'street' => 'Rua teste',
            'number' => '10', 'neighborhood' => 'Centro', 'city' => 'Campinas', 'state' => 'SP',
        ];
    }

    protected function assertValidationError(string $field, callable $operation, ?string $message = null): void
    {
        try {
            $operation();
            $this->fail("Expected a validation error for {$field}.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
            if ($message !== null) {
                $this->assertContains($message, $exception->errors()[$field]);
            }
        }
    }
}
