<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PreorderReviewPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_hides_payment_controls_and_dispatch_promises(): void
    {
        $order = (new Order)->forceFill([
            'number' => 'SABA-000001',
            'status' => OrderStatus::RECEIVED,
            'payment_status' => PaymentStatus::APPROVED,
            'preorder_dispatch_on' => '2027-01-25',
            'preorder_review_payment_id' => 1,
        ]);

        foreach (['store.payment-status', 'livewire.store.shipping-quote-checkout'] as $view) {
            $this->view($view, ['order' => $order])
                ->assertSee('Pagamento em análise pela loja.')
                ->assertSee('não faça um novo pagamento')
                ->assertDontSee('25/01/2027')
                ->assertDontSee('Pagamento confirmado')
                ->assertDontSee('wire:click="confirmPayment"', false)
                ->assertDontSee(route('store.order.payment-retry', $order->number));
        }
    }
}
