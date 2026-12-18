<?php

declare(strict_types=1);

namespace Tests\Feature\Shipping;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Shipping\Enums\ShipmentDocumentType;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Enums\ShippingFailureReason;
use App\Domain\Shipping\Exceptions\ShippingProviderFailed;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\ShippingFixtures;
use Tests\Support\UnexpectedShippingFailureProvider;
use Tests\TestCase;

final class ShippingFailureHandlingTest extends TestCase
{
    use RefreshDatabase;
    use ShippingFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        UnexpectedShippingFailureProvider::$purchaseCalls = 0;
    }

    public function test_balance_shortage_opens_actionable_modal_and_retry_reopens_generation(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        Http::fake([
            '*/api/v2/me/cart' => Http::response(
                json_encode(['id' => 'external-1', 'price' => 14.61, 'protocol' => 'TEST'], JSON_THROW_ON_ERROR),
                200,
                ['Content-Type' => 'application/json'],
            ),
            '*/api/v2/me/shipment/checkout' => Http::response([
                'message' => 'Seu saldo de R$ 0.00 é insuficiente para o pagamento com a carteira no valor de R$ 14.61.',
            ], 422),
        ]);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->mountAction('generateLabel')
            ->fillForm([
                'shipping_document_type' => ShipmentDocumentType::INVOICE->value,
                'invoice_key' => $this->validInvoiceKey(),
            ])
            ->callMountedAction()
            ->assertSet('blockingOperationModalOpen', true)
            ->assertSet('blockingOperationTitle', 'Saldo insuficiente no Melhor Envio')
            ->assertSet('blockingOperationPrimaryLabel', 'Adicionar saldo no Melhor Envio')
            ->assertSet('blockingOperationPrimaryUrl', 'https://sandbox.melhorenvio.com.br/painel/melhor-carteira')
            ->assertSet('blockingOperationPrimaryOpenInNewTab', true)
            ->assertSet('blockingOperationRetryAvailable', true)
            ->assertSee('O envio está no carrinho do Melhor Envio, mas a compra da etiqueta não foi concluída')
            ->assertSee('Saldo disponível: R$ 0,00')
            ->assertSee('Valor da etiqueta: R$ 14,61')
            ->assertSee('Valor faltante: R$ 14,61')
            ->assertSee('Adicionar saldo no Melhor Envio')
            ->assertSee('Tentar novamente')
            ->call('retryBlockingOperation')
            ->assertSet('blockingOperationModalOpen', false)
            ->assertActionMounted('generateLabel');

        $shipment = $order->shipments()->sole();
        $this->assertSame(ShipmentStatus::CART_CREATED, $shipment->status);
        $this->assertSame(1461, $shipment->provider_price_cents);
        $this->assertNull($shipment->operation_phase);
        $this->assertSame(OrderStatus::PROCESSING, $order->fresh()->status);
        Http::assertSentCount(2);
    }

    public function test_402_balance_rejection_is_definitive_and_keeps_cart_for_retry(): void
    {
        $order = $this->order();
        Http::fake([
            '*/api/v2/me/cart' => Http::response(json_encode(['id' => 'external-1', 'price' => 14.61], JSON_THROW_ON_ERROR), 200, ['Content-Type' => 'application/json']),
            '*/api/v2/me/shipment/checkout' => Http::response(['message' => 'Sem saldo suficiente na carteira.'], 402),
        ]);

        try {
            $this->generate($order);
            self::fail('Expected insufficient balance failure');
        } catch (ShippingProviderFailed $exception) {
            $this->assertTrue($exception->isInsufficientBalance());
            $this->assertSame(ShippingFailureReason::InsufficientBalance, $exception->reason);
            $this->assertFalse($exception->uncertain);
            $this->assertSame(402, $exception->httpStatus);
        }

        $shipment = $order->shipments()->sole();
        $this->assertSame(ShipmentStatus::CART_CREATED, $shipment->status);
        $this->assertNull($shipment->operation_phase);
        $this->assertSame(1461, $shipment->provider_price_cents);
        Http::assertSentCount(2);
    }

    public function test_invalid_post_response_pauses_operation_instead_of_showing_generic_failure(): void
    {
        $order = $this->order();
        Http::fake([
            '*/api/v2/me/cart' => Http::response('not-json', 200, ['Content-Type' => 'text/html']),
        ]);

        try {
            $this->generate($order);
            self::fail('Expected uncertain cart response');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Verificar envio', (string) collect($exception->errors())->flatten()->first());
        }

        $shipment = $order->shipments()->sole();
        $this->assertSame(ShipmentStatus::PENDING, $shipment->status);
        $this->assertSame('cart_in_progress', $shipment->operation_phase);
        Http::assertSentCount(1);
    }

    public function test_malformed_cart_price_keeps_uncertain_phase_and_does_not_charge_again(): void
    {
        $order = $this->order();
        Http::fake([
            '*/api/v2/me/cart' => Http::response(['id' => 'external-1', 'price' => ['invalid']]),
        ]);

        try {
            $this->generate($order);
            self::fail('Expected invalid cart price failure');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Verificar envio', (string) collect($exception->errors())->flatten()->first());
        }

        $shipment = $order->shipments()->sole();
        $this->assertSame(ShipmentStatus::PENDING, $shipment->status);
        $this->assertSame('cart_in_progress', $shipment->operation_phase);
        Http::assertSentCount(1);
    }

    public function test_unexpected_local_exception_after_purchase_request_preserves_phase_without_retry(): void
    {
        $order = $this->order();
        config(['shipping.providers.melhor_envio' => UnexpectedShippingFailureProvider::class]);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $this->generate($order);
                self::fail('Expected paused purchase operation');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Verificar envio', (string) collect($exception->errors())->flatten()->first());
            }
        }

        $shipment = $order->shipments()->sole();
        $this->assertSame(ShipmentStatus::CART_CREATED, $shipment->status);
        $this->assertSame('purchase_in_progress', $shipment->operation_phase);
        $this->assertSame(1, UnexpectedShippingFailureProvider::$purchaseCalls);
    }

    public function test_invalid_read_response_is_not_marked_as_uncertain(): void
    {
        $this->integration();
        Http::fake([
            '*/api/v2/me/shipment/services' => Http::response('broken', 200, ['Content-Type' => 'text/html']),
        ]);

        try {
            app(\App\Infrastructure\Shipping\MelhorEnvio\MelhorEnvioClient::class)->get('/api/v2/me/shipment/services');
            self::fail('Expected invalid response');
        } catch (ShippingProviderFailed $exception) {
            $this->assertSame(ShippingFailureReason::InvalidResponse, $exception->reason);
            $this->assertFalse($exception->uncertain);
        }
    }
}
