<?php

declare(strict_types=1);

namespace App\Domain\Order\Models;

use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Customer\Models\Customer;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Shipping\Enums\ShipmentDocumentType;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Domain\Shipping\Models\Shipment;
use App\Support\BrazilianMoney;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

final class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'number',
        'checkout_token',
        'checkout_session_hash',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_document',
        'status',
        'cancellation_reason',
        'payment_status',
        'subtotal_cents',
        'preparation_days',
        'preorder_dispatch_on',
        'shipping_cents',
        'discount_cents',
        'coupon_id',
        'coupon_code',
        'total_cents',
        'shipping_pricing_status',
        'shipping_option_id',
        'shipping_provider', 'shipping_integration_id', 'shipping_environment',
        'shipping_service_id',
        'shipping_name',
        'shipping_description',
        'shipping_quote_snapshot',
        'carrier',
        'tracking_code',
        'tracking_url',
        'invoice_key',
        'dce_key',
        'shipping_document_type',
        'ready_for_shipping_at',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_pricing_status' => ShippingPricingStatus::class,
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal_cents' => 'integer',
            'preparation_days' => 'integer',
            'preorder_dispatch_on' => 'immutable_date',
            'preorder_review_payment_id' => 'integer',
            'preorder_financial_resolved_at' => 'immutable_datetime',
            'preorder_financial_resolution' => 'array',
            'shipping_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
            'shipping_quote_snapshot' => 'array',
            'shipping_document_type' => ShipmentDocumentType::class,
            'ready_for_shipping_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected $hidden = ['checkout_token', 'checkout_session_hash', 'preorder_review_payment_id', 'preorder_financial_resolution'];

    public function formattedTotal(): string
    {
        return $this->total_cents === null ? 'A definir' : BrazilianMoney::display($this->total_cents);
    }

    public function hasPreorder(): bool
    {
        return $this->preorder_dispatch_on !== null;
    }

    public function assertFulfillablePreorder(): void
    {
        if (! $this->hasPreorder()) {
            return;
        }
        $items = $this->items()->where('availability_snapshot', 'preorder')->pluck('quantity', 'id');
        $allocated = InventoryReservation::query()->whereIn('order_item_id', $items->keys())
            ->where('pool_type', PreorderAvailability::POOL)->whereNotNull('consumed_at')->whereNull('released_at')
            ->pluck('quantity', 'order_item_id');
        if ($this->status === OrderStatus::CANCELLED || $this->payment_status !== PaymentStatus::APPROVED
            || $this->preorder_review_payment_id !== null || $items->isEmpty()
            || $items->contains(fn ($quantity, $id) => (int) ($allocated[$id] ?? 0) !== (int) $quantity)) {
            throw ValidationException::withMessages(['preorder' => 'Pré-venda bloqueada: confirme o pagamento e a alocação de capacidade antes de atender o pedido.']);
        }
    }

    public function formattedShipping(): string
    {
        return $this->shipping_cents === null ? 'A definir' : BrazilianMoney::display($this->shipping_cents);
    }

    public function shippingQuotes(): HasMany
    {
        return $this->hasMany(OrderShippingQuote::class)->orderByDesc('revision');
    }

    public function latestShippingQuote(): HasOne
    {
        return $this->hasOne(OrderShippingQuote::class)->ofMany('revision', 'max');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function address(): HasOne
    {
        return $this->hasOne(OrderAddress::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
