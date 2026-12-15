<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Support\Analytics\AnalyticsSettings;
use App\Support\Consent\CookieConsent;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

final class RecordOrderAnalytics
{
    // Never persist Livewire URLs, order numbers, signed links or provider identifiers.
    private const PAGE = '/checkout';

    private const RECONCILE_BATCH_SIZE = 200;

    private const RECONCILE_CURSOR = 'analytics:purchase-reconcile-cursor';

    public static function afterCommit(Closure $callback): void
    {
        if (AnalyticsSettings::enabled()) {
            DB::afterCommit(static fn () => AnalyticsGuard::attempt($callback));
        }
    }

    public static function purchaseAfterCommit(int $orderId): void
    {
        self::afterCommit(static fn () => app(self::class)->purchase($orderId));
    }

    public function orderCreated(Order $order): void
    {
        app(AnalyticsSessionContext::class)->withCurrent(request(), self::PAGE, function (int $sessionId, array $consent) use ($order): void {
            DB::table('analytics_order_attributions')->insert([
                'order_id' => $order->id,
                'session_id' => $sessionId,
                'consent_version' => $consent['version'],
                'consent_expires_at' => AnalyticsGuard::at(CarbonImmutable::parse($consent['expires_at'])),
                'created_at' => AnalyticsGuard::at(),
            ]);

            DB::table('analytics_events')->insert($this->event(
                'order_created', $order->id, $order->id, $sessionId, $order->total_cents, $order->created_at,
            ));
        });
    }

    public function paymentStarted(Payment $payment): void
    {
        if (! DB::table('analytics_order_attributions')->where('order_id', $payment->order_id)->exists()) {
            return;
        }

        app(AnalyticsSessionContext::class)->withCurrent(request(), self::PAGE, function (int $sessionId, array $consent) use ($payment): void {
            // A signed quote can be opened in another browser. Do not join two visitors' journeys.
            $attribution = DB::table('analytics_order_attributions as attribution')
                ->join('analytics_sessions as original', 'original.id', '=', 'attribution.session_id')
                ->join('analytics_sessions as current_session', 'current_session.visitor_id', '=', 'original.visitor_id')
                ->where('current_session.id', $sessionId)
                ->where('attribution.order_id', $payment->order_id)
                ->where('attribution.consent_version', $consent['version'])
                ->where('attribution.consent_expires_at', '>', AnalyticsGuard::at())
                ->where('attribution.created_at', '>', $this->retentionCutoff())
                ->first(['attribution.session_id']);

            if ($attribution !== null) {
                DB::table('analytics_events')->upsert($this->event(
                    'payment_started', $payment->id, $payment->order_id, (int) $attribution->session_id,
                    $payment->amount_cents, $payment->created_at, ['gateway' => $payment->gateway],
                ), ['event_uuid'], ['event_uuid']);
            }
        });
    }

    public function shippingQuoteAccepted(Order $order, int $quoteId, CarbonInterface $acceptedAt): void
    {
        // Do not attach activity from a forwarded quote link to the original visitor.
        app(AnalyticsSessionContext::class)->withVisitor(request(), function (int $visitorId) use ($order, $quoteId, $acceptedAt): void {
            $attribution = DB::table('analytics_order_attributions as attribution')
                ->join('analytics_sessions as session', 'session.id', '=', 'attribution.session_id')
                ->where('session.visitor_id', $visitorId)
                ->where('attribution.order_id', $order->id)
                ->where('attribution.consent_version', CookieConsent::version())
                ->where('attribution.consent_expires_at', '>', AnalyticsGuard::at())
                ->where('attribution.created_at', '>', $this->retentionCutoff())
                ->first(['attribution.session_id']);

            if ($attribution !== null) {
                $this->writeOnce('shipping_quote_accepted', $quoteId, $order->id, (int) $attribution->session_id, $order->shipping_cents, $acceptedAt);
            }
        });
    }

    public function orderCancelled(Order $order): void
    {
        $this->withAttribution($order->id, function (object $attribution) use ($order): void {
            $this->writeOnce('order_cancelled', $order->id, $order->id, (int) $attribution->session_id, $order->total_cents, $order->cancelled_at);
        });
    }

    public function paymentFailed(Payment $payment): void
    {
        $reason = match ($payment->status) {
            PaymentStatus::FAILED => 'provider_rejected',
            PaymentStatus::CANCELLED => 'provider_cancelled',
            default => null,
        };
        if ($reason === null) {
            return;
        }

        $this->withAttribution($payment->order_id, function (object $attribution) use ($payment, $reason): void {
            $this->writeOnce('payment_failed', $payment->id, $payment->order_id, (int) $attribution->session_id,
                $payment->amount_cents, $payment->last_checked_at ?? $payment->updated_at, ['gateway' => $payment->gateway, 'reason' => $reason]);
        });
    }

    public function refund(Payment $payment): void
    {
        if ($payment->gateway !== 'mercado_pago' || $payment->status !== PaymentStatus::REFUNDED || $payment->provider_status !== 'refunded') {
            return;
        }

        $this->withAttribution($payment->order_id, function (object $attribution) use ($payment): void {
            $this->writeOnce('refund', $payment->id, $payment->order_id, (int) $attribution->session_id,
                $payment->amount_cents, $payment->last_checked_at, ['gateway' => $payment->gateway, 'environment' => $payment->environment]);
        });
    }

    private function withAttribution(int $orderId, Closure $callback): mixed
    {
        return DB::transaction(function () use ($orderId, $callback): mixed {
            $visitorId = DB::table('analytics_order_attributions as attribution')
                ->join('analytics_sessions as session', 'session.id', '=', 'attribution.session_id')
                ->where('attribution.order_id', $orderId)
                ->value('session.visitor_id');

            if ($visitorId === null) {
                return null;
            }

            // Follow the same visitor-first lock order as collection and revocation.
            $visitor = DB::table('analytics_visitors')->where('id', $visitorId)->lockForUpdate()->first();
            $attributions = DB::table('analytics_order_attributions')->where('order_id', $orderId);
            $attribution = $attributions->lockForUpdate()->first();
            $now = AnalyticsGuard::at();
            if ($visitor === null || $visitor->revoked_at !== null || $visitor->identity_expires_at <= $now
                || $attribution === null || $attribution->consent_expires_at <= $now || $attribution->created_at <= $this->retentionCutoff()
                || (int) $attribution->consent_version !== CookieConsent::version()) {
                return null;
            }

            return $callback($attribution, $now);
        }, 3);
    }

    public function purchase(int $orderId): bool
    {
        return $this->withAttribution($orderId, function (object $attribution, string $now) use ($orderId): bool {
            if ($attribution->purchase_recorded_at !== null) {
                return false;
            }

            $order = Order::query()->where('payment_status', PaymentStatus::APPROVED->value)->find($orderId, [
                'id', 'status', 'total_cents', 'preorder_review_payment_id', 'preorder_financial_resolved_at',
            ]);
            if ($order === null || $order->total_cents === null) {
                return false;
            }

            $payment = Payment::query()->where('order_id', $orderId)
                ->where('status', PaymentStatus::APPROVED->value)
                ->where('amount_cents', $order->total_cents)
                ->where(function (Builder $query): void {
                    $query->where(fn (Builder $fake) => $fake->where('gateway', 'fake')->where('is_demo', true))
                        ->orWhere(fn (Builder $asaas) => $asaas->where('gateway', 'asaas')->whereIn('provider_status', ['PAID', 'CONFIRMED', 'RECEIVED']))
                        ->orWhere(fn (Builder $mercado) => $mercado->where('gateway', 'mercado_pago')->where('provider_status', 'processed')->where('status_detail', 'accredited'));
                })
                ->orderBy('needs_review')->orderBy('id')->first();
            if ($payment === null) {
                return false;
            }

            // Item reporting joins the immutable order_items snapshots by order_id.
            $event = $this->event('purchase', $orderId, $orderId, (int) $attribution->session_id, $payment->amount_cents,
                $payment->last_checked_at ?? $payment->updated_at, [
                    'gateway' => $payment->gateway,
                    'is_demo' => $payment->is_demo,
                    'environment' => $payment->environment,
                    'fulfillment_pending' => $payment->needs_review || $order->preorder_review_payment_id !== null
                        || $order->preorder_financial_resolved_at !== null
                        || in_array($order->status, [OrderStatus::RECEIVED, OrderStatus::CANCELLED], true),
                ]);

            $events = DB::table('analytics_events');
            $alreadyRecorded = (clone $events)->where('event_uuid', $event['event_uuid'])->exists();
            if (! $alreadyRecorded) {
                $events->insert($event);
            }
            DB::table('analytics_order_attributions')->where('order_id', $orderId)->update(['purchase_recorded_at' => $now]);

            return ! $alreadyRecorded;
        }) ?? false;
    }

    public function reconcile(): int
    {
        if (! AnalyticsSettings::enabled()) {
            return 0;
        }

        $cache = Cache::store('database');
        $cursor = $cache->get(self::RECONCILE_CURSOR);
        $after = (int) ($cursor['after'] ?? 0);
        // Snapshot the upper bound so new orders cannot indefinitely postpone wrapping.
        $through = (int) ($cursor['through'] ?? DB::table('analytics_order_attributions')->max('order_id'));
        $now = AnalyticsGuard::at();
        $candidates = DB::table('analytics_order_attributions as attribution')
            ->join('orders', 'orders.id', '=', 'attribution.order_id')
            ->join('analytics_sessions as session', 'session.id', '=', 'attribution.session_id')
            ->join('analytics_visitors as visitor', 'visitor.id', '=', 'session.visitor_id')
            ->where('orders.payment_status', PaymentStatus::APPROVED->value)
            ->whereNull('attribution.purchase_recorded_at')
            ->where('attribution.created_at', '>', $this->retentionCutoff())
            ->where('attribution.consent_version', CookieConsent::version())
            ->where('attribution.consent_expires_at', '>', $now)
            ->whereNull('visitor.revoked_at')
            ->where('visitor.identity_expires_at', '>', $now)
            ->where('attribution.order_id', '>', $after)
            ->where('attribution.order_id', '<=', $through)
            ->orderBy('attribution.order_id')->limit(self::RECONCILE_BATCH_SIZE)
            ->pluck('attribution.order_id');

        $recorded = 0;
        foreach ($candidates as $orderId) {
            $recorded += (int) $this->purchase((int) $orderId);
        }

        if ($candidates->count() < self::RECONCILE_BATCH_SIZE || (int) $candidates->last() === $through) {
            $cache->forget(self::RECONCILE_CURSOR);
        } else {
            $cache->forever(self::RECONCILE_CURSOR, ['after' => (int) $candidates->last(), 'through' => $through]);
        }

        return $recorded;
    }

    private function retentionCutoff(): string
    {
        return AnalyticsGuard::at(CarbonImmutable::now('UTC')->subDays(max(1, (int) AnalyticsSettings::retentionDays())));
    }

    private function writeOnce(string $name, int $key, int $orderId, int $sessionId, ?int $value, ?CarbonInterface $at, array $properties = []): void
    {
        DB::table('analytics_events')->upsert($this->event($name, $key, $orderId, $sessionId, $value, $at, $properties), ['event_uuid'], ['event_uuid']);
    }

    private function event(string $name, int $key, int $orderId, int $sessionId, ?int $value, ?CarbonInterface $at, array $properties = []): array
    {
        return [
            'event_uuid' => Uuid::uuid5(Uuid::NAMESPACE_URL, "saba:analytics:{$name}:{$key}")->toString(),
            'session_id' => $sessionId,
            'event_name' => $name,
            'page_path' => self::PAGE,
            'order_id' => $orderId,
            'value_cents' => $value,
            'properties' => $properties === [] ? null : json_encode($properties, JSON_THROW_ON_ERROR),
            'occurred_at' => AnalyticsGuard::at($at),
            'received_at' => AnalyticsGuard::at(),
        ];
    }
}
