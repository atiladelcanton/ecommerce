<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Domain\Payment\Data\PaymentAvailability;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Infrastructure\Payments\PaymentGatewayRegistry;

final class ResolvePaymentAvailabilityAction
{
    public function __construct(private readonly PaymentGatewayRegistry $registry) {}

    public function execute(): PaymentAvailability
    {
        $integration = $this->registry->active();

        if ($integration !== null) {
            if (! $this->registry->configured($integration)) {
                return PaymentAvailability::unavailable('A integração de pagamento está incompleta. Entre em contato com a loja para concluir sua compra.');
            }

            if ($integration->provider === 'asaas') {
                return $this->asaas($integration);
            }

            // Legacy provider is only reachable through the testing override.
            return new PaymentAvailability(true, false, $integration->provider, [], null);
        }

        if ($this->registry->fakeAllowed()) {
            return PaymentAvailability::demo();
        }

        return PaymentAvailability::unavailable('O pagamento online ainda não está disponível. Entre em contato com a loja para concluir sua compra.');
    }

    private function asaas(PaymentIntegration $integration): PaymentAvailability
    {
        $configuration = $integration->configuration ?? [];
        $methods = [];
        if (($configuration['pix'] ?? false) === true) {
            $methods[] = ['key' => 'pix', 'label' => 'Pix'];
        }
        if (($configuration['credit_card'] ?? false) === true) {
            $methods[] = ['key' => 'credit_card', 'label' => 'Cartão de crédito'];
        }

        return new PaymentAvailability(true, false, 'asaas', $methods, null);
    }
}
