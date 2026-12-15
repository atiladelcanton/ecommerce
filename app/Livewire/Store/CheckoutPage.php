<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Support\Analytics\AnalyticsSettings;
use App\Actions\Address\LookupPostalCodeAction;
use App\Actions\Analytics\RecordCommercialEvent;
use App\Actions\Cart\GetCartAction;
use App\Actions\Coupon\QuoteCouponAction;
use App\Actions\Customer\CreateCustomerAddressAction;
use App\Actions\Order\CheckoutPreparationReview;
use App\Actions\Order\CreateInitialOrderAction;
use App\Actions\Order\GetCheckoutSummaryAction;
use App\Actions\Order\GetCheckoutTokenAction;
use App\Actions\Order\ValidateCheckoutData;
use App\Domain\Address\Exceptions\PostalCodeLookupFailed;
use App\Domain\Customer\Models\CustomerAddress;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Support\CheckoutCoupon;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class CheckoutPage extends Component
{
    private const STARTED_CHECKOUT_KEY = 'store.checkout.analytics_started';

    #[Locked]
    public string $checkoutToken;

    #[Locked]
    public string $reviewedPreparation = '';

    #[Locked]
    public bool $onStorefront = false;

    private ?string $previousPostalCode = null;

    private ?string $previousShippingOption = null;

    public ?string $postalCodeMessage = null;

    public string $couponCode = '';

    public ?string $couponMessage = null;

    public string $addressChoice = 'new';

    public array $savedAddresses = [];

    public bool $saveNewAddress = false;

    public bool $makeDefaultAddress = false;

    public array $form = [
        'name' => '', 'email' => '', 'phone' => '', 'document' => '',
        'postal_code' => '', 'street' => '', 'number' => '', 'complement' => '',
        'neighborhood' => '', 'city' => '', 'state' => '', 'shipping_option' => 'standard',
    ];

    public function mount(GetCheckoutTokenAction $token, AuthFactory $auth): void
    {
        $this->onStorefront = request()->routeIs('store.checkout');
        $this->checkoutToken = $token->execute();
        $this->couponCode = app(CheckoutCoupon::class)->get($this->checkoutToken) ?? '';
        $customer = $auth->guard('customer')->user();
        if (! $customer) {
            return;
        }

        $this->form['name'] = $customer->name;
        $this->form['email'] = $customer->email;
        $this->form['phone'] = $customer->phone ?? '';
        $this->form['document'] = $customer->document;

        $addresses = $customer->addresses()->get();
        $this->savedAddresses = $addresses->map(fn (CustomerAddress $address): array => [
            'id' => $address->id,
            'label' => $address->label ?: 'Endereço',
            'postal_code' => $address->postal_code,
            'street' => $address->street,
            'number' => $address->number,
            'complement' => $address->complement,
            'neighborhood' => $address->neighborhood,
            'city' => $address->city,
            'state' => $address->state,
            'is_default' => $address->is_default,
        ])->all();

        $default = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        if ($default) {
            $this->addressChoice = 'saved:'.$default->id;
            $this->fillAddress($default);
        }
    }

    public function updatedAddressChoice(string $value): void
    {
        if ($value === 'new') {
            foreach (['postal_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state'] as $field) {
                $this->form[$field] = '';
            }
            $this->postalCodeMessage = null;

            return;
        }

        if (! str_starts_with($value, 'saved:')) {
            return;
        }
        $id = (int) substr($value, 6);
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }
        $address = $customer->addresses()->whereKey($id)->first();
        if ($address) {
            $this->fillAddress($address);
        }
    }

    public function updating(string $property): void
    {
        if (! $this->tracksCheckoutUpdate()) {
            return;
        }
        if (in_array($property, ['form.postal_code', 'form', 'addressChoice'], true)) {
            $this->previousPostalCode ??= $this->analyticsPostalCode();
        }
        if ($property === 'form.shipping_option') {
            $this->previousShippingOption ??= is_string($this->form['shipping_option'] ?? null) ? $this->form['shipping_option'] : '';
        }
    }

    public function updated(string $property): void
    {
        if ($property !== 'form.postal_code') {
            return;
        }
        $this->postalCodeMessage = null;
        $this->resetValidation('postal_code');
        try {
            $address = app(LookupPostalCodeAction::class)->execute(is_string($this->form['postal_code'] ?? null) ? $this->form['postal_code'] : '');
        } catch (PostalCodeLookupFailed) {
            $this->postalCodeMessage = 'Não foi possível consultar o CEP agora. Você pode preencher o endereço manualmente.';

            return;
        }
        if (! $address) {
            $this->postalCodeMessage = 'CEP não encontrado. Preencha o endereço manualmente.';

            return;
        }
        $this->form['street'] = $address->street;
        $this->form['neighborhood'] = $address->neighborhood;
        $this->form['city'] = $address->city;
        $this->form['state'] = $address->state;
        if ($address->complement !== null && trim((string) ($this->form['complement'] ?? '')) === '') {
            $this->form['complement'] = $address->complement;
        }
        $this->resetValidation(['street', 'neighborhood', 'city', 'state']);
    }

    public function applyCoupon(QuoteCouponAction $validate, GetCartAction $cart): void
    {
        $this->resetValidation('coupon');
        $summary = $cart->execute();
        try {
            $offer = $validate->execute($this->couponCode, array_values($summary['items']), $summary['subtotal']);
        } catch (ValidationException $exception) {
            if ($this->tracksCheckoutUpdate()) {
                RecordCommercialEvent::record('coupon_rejected', '/checkout');
            }

            throw $exception;
        }
        $coupon = app(CheckoutCoupon::class);
        $changed = $this->tracksCheckoutUpdate() && $coupon->get($this->checkoutToken) !== $offer['coupon']->code;
        $coupon->set($this->checkoutToken, $offer['coupon']->code);
        $this->couponCode = $offer['coupon']->code;
        $this->couponMessage = 'Cupom aplicado com sucesso.';
        if ($changed) {
            RecordCommercialEvent::record('coupon_applied', '/checkout', ['value_cents' => $offer['discount']], [
                'coupon_id' => $offer['coupon']->id,
            ]);
        }
    }

    public function removeCoupon(): void
    {
        $coupon = app(CheckoutCoupon::class);
        $hadCoupon = $this->tracksCheckoutUpdate() && $coupon->get($this->checkoutToken) !== null;
        $coupon->forget($this->checkoutToken);
        $this->couponCode = '';
        $this->couponMessage = 'Cupom removido.';
        $this->resetValidation('coupon');
        if ($hadCoupon) {
            RecordCommercialEvent::record('coupon_removed', '/checkout');
        }
    }

    public function submit(CreateInitialOrderAction $action, CreateCustomerAddressAction $createAddress): void
    {
        $this->completeCheckout($action, $createAddress, false);
    }

    public function requestShippingQuote(CreateInitialOrderAction $action, CreateCustomerAddressAction $createAddress): void
    {
        $this->completeCheckout($action, $createAddress, true);
    }

    private function completeCheckout(CreateInitialOrderAction $action, CreateCustomerAddressAction $createAddress, bool $requestFreight): void
    {
        $this->resetValidation();
        $customer = auth('customer')->user();
        if ($customer) {
            // Identity belongs to the authenticated account; document cannot be changed during checkout.
            $this->form['name'] = $customer->name;
            $this->form['email'] = $customer->email;
            $this->form['phone'] = $customer->phone ?? '';
            $this->form['document'] = $customer->document;
            if (str_starts_with($this->addressChoice, 'saved:')) {
                $id = (int) substr($this->addressChoice, 6);
                $saved = $customer->addresses()->whereKey($id)->first();
                if (! $saved) {
                    throw ValidationException::withMessages(['address' => 'Selecione um endereço válido.']);
                }
                $this->fillAddress($saved);
            }
        }

        $order = $requestFreight
            ? $action->requestShippingQuote($this->form, $this->checkoutToken, $this->reviewedPreparation)
            : $action->execute($this->form, $this->checkoutToken, $this->reviewedPreparation);

        // Replays return an existing model. Only the first accepted request counts.
        if ($requestFreight && $this->tracksCheckoutUpdate() && $order->wasRecentlyCreated
            && $order->shipping_pricing_status === ShippingPricingStatus::AWAITING_QUOTE) {
            RecordCommercialEvent::record('shipping_quote_requested', '/checkout');
        }

        if ($customer && $this->addressChoice === 'new' && $this->saveNewAddress) {
            $createAddress->execute($customer, array_merge($this->form, [
                'label' => 'Endereço',
                'is_default' => $this->makeDefaultAddress,
            ]));
        }

        $this->dispatch('cart-updated');
        $this->redirectRoute('store.order.confirmation', ['number' => $order->number]);
    }

    public function render(): View
    {
        $summary = app(GetCheckoutSummaryAction::class)->execute(
            is_string($this->form['postal_code'] ?? null) ? $this->form['postal_code'] : '',
            is_string($this->form['shipping_option'] ?? null) ? $this->form['shipping_option'] : '',
            app(CheckoutCoupon::class)->get($this->checkoutToken),
        );
        $this->reviewedPreparation = CheckoutPreparationReview::fingerprint($summary['cart']);

        $this->recordCheckoutSummary($summary);

        return view('livewire.store.checkout-page', [
            'summary' => $summary,
            'states' => ValidateCheckoutData::STATES,
        ]);
    }

    private function recordCheckoutSummary(array $summary): void
    {
        if (AnalyticsSettings::enabled() && request()->routeIs('store.checkout') && request()->isMethod('GET')
            && $summary['cart']['items'] !== [] && session(self::STARTED_CHECKOUT_KEY) !== $this->checkoutToken) {
            session()->put(self::STARTED_CHECKOUT_KEY, $this->checkoutToken);
            RecordCommercialEvent::record('checkout_started', '/checkout', [
                'quantity' => $summary['cart']['count'],
                'value_cents' => $summary['cart']['subtotal'],
            ]);
        }

        $destination = $this->analyticsPostalCode();
        if ($this->previousPostalCode !== null && $destination !== '' && $destination !== $this->previousPostalCode) {
            $count = count(array_filter($summary['shippingOptions'], fn ($option): bool => $option->fulfillmentMode !== 'pickup'));
            if ($count > 0 || $summary['canRequestShippingQuote'] || $summary['shippingError'] !== null) {
                RecordCommercialEvent::record($count > 0 ? 'shipping_quote' : 'shipping_unavailable', '/checkout', [], [
                    'options_count' => min(2_147_483_647, $count),
                ]);
            }
        }
        $this->previousPostalCode = null;

        if ($this->previousShippingOption !== null && ($option = $summary['selectedShipping']) && $option->id !== $this->previousShippingOption) {
            RecordCommercialEvent::record('add_shipping_info', '/checkout', ['value_cents' => $option->price], [
                'fulfillment_mode' => $option->fulfillmentMode === 'pickup' ? 'pickup' : 'delivery',
            ]);
        }
        $this->previousShippingOption = null;
    }

    private function analyticsPostalCode(): string
    {
        // Used only to detect a changed destination within this request, never in an event.
        $input = $this->form['postal_code'] ?? '';

        return is_string($input) && preg_match('/\A[0-9]{5}-?[0-9]{3}\z/', trim($input)) ? str_replace('-', '', trim($input)) : '';
    }

    private function tracksCheckoutUpdate(): bool
    {
        return AnalyticsSettings::enabled() && $this->onStorefront && request()->routeIs('*livewire.update');
    }

    private function fillAddress(CustomerAddress $address): void
    {
        foreach (['postal_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state'] as $field) {
            $this->form[$field] = (string) ($address->{$field} ?? '');
        }
    }
}
