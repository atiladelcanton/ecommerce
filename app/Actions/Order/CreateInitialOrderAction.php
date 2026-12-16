<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Analytics\RecordOrderAnalytics;
use App\Actions\Cart\ClearCartAction;
use App\Actions\Cart\GetCartAction;
use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Coupon\ManageCouponUsageAction;
use App\Actions\Coupon\QuoteCouponAction;
use App\Actions\Customer\LinkGuestOrdersToCustomerAction;
use App\Actions\Payment\ResolvePaymentAvailabilityAction;
use App\Actions\Shipping\QuoteShippingAction;
use App\Domain\Cart\CartItem;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Order\OrderTotals;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shipping\Data\ShippingOption;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Infrastructure\Cart\SessionCart;
use App\Support\CheckoutCoupon;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateInitialOrderAction
{
    public function __construct(
        private readonly Session $session,
        private readonly SessionCart $sessionCart,
        private readonly GetCartAction $cart,
        private readonly ClearCartAction $clearCart,
        private readonly ValidateCheckoutData $validate,
        private readonly QuoteShippingAction $shipping,
        private readonly AuthFactory $auth,
        private readonly ResolvePaymentAvailabilityAction $paymentAvailability,
    ) {}

    public function execute(array $input, string $token, ?string $reviewedPreparation = null): Order
    {
        return $this->create($input, $token, false, $reviewedPreparation);
    }

    public function requestShippingQuote(array $input, string $token, ?string $reviewedPreparation = null): Order
    {
        $input['shipping_option'] = 'manual:pending';

        return $this->create($input, $token, true, $reviewedPreparation);
    }

    private function create(array $input, string $token, bool $requestFreight, ?string $reviewedPreparation): Order
    {
        if (! Str::isUuid($token)) {
            throw ValidationException::withMessages(['checkout' => 'Reabra o checkout para finalizar seu pedido.']);
        }
        $owner = hash('sha256', $this->session->getId());
        try {
            $order = Cache::lock('checkout:'.$token, 30)->block(5, function () use ($input, $token, $owner, $requestFreight, $reviewedPreparation): Order {
                $existing = Order::query()->where('checkout_token', $token)->first();
                if ($existing) {
                    abort_unless(hash_equals($existing->checkout_session_hash, $owner), 404);

                    return $existing;
                }
                if ($this->session->get(GetCheckoutTokenAction::SESSION_KEY) !== $token) {
                    throw ValidationException::withMessages(['checkout' => 'Reabra o checkout para finalizar seu pedido.']);
                }
                $data = $this->validate->execute($input);
                if (! $requestFreight) {
                    $availability = $this->paymentAvailability->execute();
                    if (! $availability->available) {
                        throw ValidationException::withMessages([
                            'payment' => $availability->unavailableReason ?? 'O pagamento online ainda não está disponível. Entre em contato com a loja para concluir sua compra.',
                        ]);
                    }
                }

                return DB::transaction(function () use ($data, $input, $token, $owner, $requestFreight, $reviewedPreparation): Order {
                    $stored = $this->sessionCart->items();
                    if ($stored === []) {
                        throw ValidationException::withMessages(['cart' => 'Seu carrinho está vazio. Adicione produtos antes de finalizar.']);
                    }
                    $ids = array_unique(array_map(fn (CartItem $item): int => $item->productId, $stored));
                    // Lock catalog rows before reading prices/variants for the immutable snapshots.
                    Product::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get(['id']);
                    ProductVariant::query()->whereIn('product_id', $ids)->orderBy('id')->lockForUpdate()->get(['id']);
                    $cart = $this->cart->summarize($stored, validateStock: true);
                    $blocked = collect($cart['items'])->first(fn (array $line): bool => $line['blocked'] ?? false);
                    if ($blocked) {
                        throw ValidationException::withMessages(['cart' => $blocked['blockedReason']]);
                    }
                    if (count($cart['items']) !== count($stored)) {
                        throw ValidationException::withMessages(['cart' => 'Alguns produtos não estão mais disponíveis. Revise seu carrinho.']);
                    }
                    if ($reviewedPreparation !== null && ! hash_equals(CheckoutPreparationReview::fingerprint($cart), $reviewedPreparation)) {
                        throw ValidationException::withMessages(['checkout' => 'As condições de preparação mudaram. Confira o resumo atualizado e confirme novamente.']);
                    }
                    try {
                        $options = $this->shipping->execute($cart, $data['postal_code']);
                    } catch (ValidationException $exception) {
                        if (! $requestFreight || ! isset($exception->errors()['shipping_option'])) {
                            throw $exception;
                        }
                        $options = [];
                    }
                    $shipping = collect($options)->first(fn (ShippingOption $option): bool => $option->id === $data['shipping_option']);
                    if ($requestFreight) {
                        if (collect($options)->contains(fn (ShippingOption $option): bool => $option->fulfillmentMode !== 'pickup')) {
                            throw ValidationException::withMessages(['shipping_option' => 'Encontramos opções de entrega. Selecione uma delas para continuar.']);
                        }
                        $shipping = null;
                    } elseif (! $shipping) {
                        throw ValidationException::withMessages(['shipping_option' => 'Selecione uma forma de entrega disponível.']);
                    }
                    // The UI applies into the checkout token session; the optional
                    // input code is retained for older server-side entry points.
                    $couponCode = app(CheckoutCoupon::class)->get($token);
                    if ($couponCode === null && is_string($input['coupon_code'] ?? null)) {
                        $couponCode = trim($input['coupon_code']);
                    }
                    $coupon = $couponCode !== null && $couponCode !== ''
                        ? app(QuoteCouponAction::class)->execute($couponCode, array_values($cart['items']), $cart['subtotal'])
                        : null;
                    $discount = $coupon['discount'] ?? 0;
                    $totals = $shipping ? new OrderTotals($cart['subtotal'], $shipping->price, $discount) : null;
                    $order = Order::query()->create([
                        'customer_id' => $this->auth->guard('customer')->id(),
                        'checkout_token' => $token, 'checkout_session_hash' => $owner,
                        'customer_name' => $data['name'], 'customer_email' => $data['email'],
                        'customer_phone' => $data['phone'], 'customer_document' => $data['document'],
                        'status' => OrderStatus::PENDING, 'payment_status' => PaymentStatus::PENDING,
                        'subtotal_cents' => $cart['subtotal'], 'shipping_cents' => $totals?->shipping,
                        'preparation_days' => $cart['preparationDays'],
                        'preorder_dispatch_on' => $cart['preorderDispatchOn'] ?? null,
                        'discount_cents' => $discount, 'total_cents' => $totals?->total,
                        'coupon_id' => $coupon['coupon']->id ?? null, 'coupon_code' => $coupon['coupon']->code ?? null,
                        'shipping_pricing_status' => $requestFreight ? ShippingPricingStatus::AWAITING_QUOTE : null,
                        'shipping_option_id' => $shipping?->id ?? 'manual:pending',
                        'shipping_provider' => $shipping?->provider ?? 'manual',
                        'shipping_integration_id' => $shipping?->integrationId,
                        'shipping_environment' => $shipping?->environment,
                        'shipping_service_id' => $shipping?->serviceExternalId,
                        'shipping_name' => $shipping?->name ?? 'Entrega sob consulta',
                        'shipping_description' => $shipping?->description ?? 'Aguardando cotação do frete',
                        'shipping_quote_snapshot' => $shipping?->snapshot() ?? ['provider' => 'manual', 'fulfillment_mode' => 'manual', 'pricing_status' => 'awaiting_quote'],
                        'carrier' => $shipping?->carrierName,
                    ]);
                    $prefix = strtoupper(trim((string) config('storefront.order_prefix', 'SABA'))) ?: 'SABA';
                    $order->update(['number' => $prefix.'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);
                    foreach ($cart['items'] as $line) {
                        $order->items()->create([
                            'product_id' => $line['item']->productId, 'product_variant_id' => $line['item']->productVariantId,
                            'product_name' => $line['product']->name, 'product_sku' => $line['offer']->sku,
                            'variant_name' => $line['variant']?->name, 'variant_value' => $line['variant']?->value,
                            'variant_attributes_snapshot' => $line['offer']->attributes, 'shipping_measurements_snapshot' => $line['offer']->measurements,
                            'regular_unit_price' => $line['offer']->pricing->regularPrice, 'unit_price' => $line['unitPrice'],
                            'quantity' => $line['item']->quantity, 'total' => $line['subtotal'], 'preparation_days' => $line['preparationDays'],
                            'availability_snapshot' => $line['product']->availability->value,
                            'preorder_dispatch_on' => $line['preorderDispatchOn'] ?? null,
                        ]);
                    }
                    $order->address()->create(array_intersect_key($data, array_flip([
                        'postal_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state',
                    ])));
                    $order->statusHistories()->create([
                        'from_status' => null, 'to_status' => OrderStatus::PENDING, 'description' => 'Pedido criado.',
                    ]);
                    app(ManageOrderInventoryAction::class)->reserve($order);
                    if ($coupon !== null) {
                        // Locks the coupon and reserves the CPF/CNPJ claim in the
                        // order transaction, including assisted-shipping requests.
                        app(ManageCouponUsageAction::class)->reserve($order, $coupon['coupon'], $discount);
                    }

                    RecordOrderAnalytics::afterCommit(static fn () => app(RecordOrderAnalytics::class)->orderCreated($order));

                    return $order;
                }, 3);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // The database uniqueness constraint is the final backstop if a lock expires.
            $order = Order::query()->where('checkout_token', $token)->where('checkout_session_hash', $owner)->first();
            if (! $order) {
                throw $exception;
            }
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['checkout' => 'Seu pedido está sendo processado. Aguarde e tente novamente.']);
        }

        if (! $requestFreight && $order->payments()->doesntExist()) {
            $order = app(PayOrderAction::class)->execute($order);
        }

        // Keep a server-side session capability for a guest order so a customer who
        // creates an account immediately after checkout can claim only orders created
        // by this browser session. This is intentionally independent from the PHP
        // session ID, which may be regenerated between requests.
        if ($order->customer_id === null) {
            $claimable = $this->session->get(LinkGuestOrdersToCustomerAction::SESSION_KEY, []);
            if (! is_array($claimable)) {
                $claimable = [];
            }
            $claimable[$order->id] = $order->checkout_token;
            $this->session->put(LinkGuestOrdersToCustomerAction::SESSION_KEY, $claimable);
        }

        // Never clear a newer cart when an old successful submission is replayed.
        if ($this->session->get(GetCheckoutTokenAction::SESSION_KEY) === $token) {
            $this->clearCart->execute();
            $this->session->forget(GetCheckoutTokenAction::SESSION_KEY);
            app(CheckoutCoupon::class)->forget($token);
        }

        return $order;
    }
}
