<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;
use Throwable;

final class PreorderConcurrencyTest extends TestCase
{
    public function test_mysql_enforces_one_product_cap_across_concurrent_variant_orders(): void
    {
        $connection = DB::connection();
        $schema = $connection->getDatabaseName();
        if (! app()->environment('testing') || $connection->getDriverName() !== 'mysql'
            || $connection->getConfig('host') !== '127.0.0.1' || $connection->getConfig('unix_socket')
            || ! preg_match('/\Anoktar_commercial_test_dev05(?:_[a-z0-9]+)?\z/', $schema)
            || ! function_exists('pcntl_fork') || ! function_exists('stream_socket_pair')) {
            $this->markTestSkipped('Requires pcntl and an empty disposable noktar_commercial_test_dev05 MySQL schema on 127.0.0.1.');
        }

        $this->assertSame([], $connection->getSchemaBuilder()->getTables($schema), 'Use a freshly created disposable schema.');
        $this->artisan('migrate', ['--database' => $connection->getName()])->assertSuccessful();

        $product = Product::factory()->create([
            'availability' => ProductAvailability::PREORDER,
            'preorder_limit' => 1,
            'preorder_unlimited' => false,
            'preorder_dispatch_on' => today()->addWeek(),
            'stock' => 10,
        ]);

        $orders = [];
        $items = [];
        foreach (['Red', 'Blue'] as $color) {
            $variant = $product->variants()->create(['name' => 'Color', 'value' => $color, 'is_active' => true, 'stock' => 5]);
            $order = Order::query()->create([
                'number' => 'DEV05-'.$color,
                'checkout_token' => (string) Str::uuid(),
                'checkout_session_hash' => hash('sha256', $color),
                'customer_name' => 'Preorder Test',
                'customer_email' => $color.'@example.test',
                'customer_phone' => '11000000000',
                'customer_document' => '00000000000',
                'status' => OrderStatus::PENDING,
                'payment_status' => PaymentStatus::PENDING,
                'subtotal_cents' => $product->price,
                'shipping_cents' => 0,
                'total_cents' => $product->price,
                'shipping_option_id' => 'test',
                'shipping_name' => 'Test delivery',
                'shipping_description' => 'Internal reservation fixture',
                'preorder_dispatch_on' => $product->preorder_dispatch_on,
            ]);
            $items[$order->id] = $order->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'variant_name' => $variant->name,
                'variant_value' => $variant->value,
                'variant_attributes_snapshot' => $variant->characteristics(),
                'availability_snapshot' => ProductAvailability::PREORDER->value,
                'preorder_dispatch_on' => $product->preorder_dispatch_on,
                'regular_unit_price' => $product->price,
                'unit_price' => $product->price,
                'quantity' => 1,
                'total' => $product->price,
            ]);
            $orders[] = $order;
        }

        $outcomes = $this->race($orders);
        $this->assertEqualsCanonicalizing([0, 2], array_values($outcomes), 'Expected one commit (0) and one capacity rejection (2).');
        $winningItem = $items[array_search(0, $outcomes, true)];

        $reservation = InventoryReservation::query()->where('product_id', $product->id)->sole();
        $this->assertSame($winningItem->id, $reservation->order_item_id);
        $this->assertSame($winningItem->product_variant_id, $reservation->product_variant_id);
        $this->assertSame(PreorderAvailability::POOL, $reservation->pool_type);
        $this->assertSame($product->preorder_limit, $reservation->quantity);
        $this->assertNull($reservation->released_at);
        $this->assertNull($reservation->consumed_at);
        $this->assertTrue($reservation->expires_at->isFuture());
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame([5, 5], $product->variants()->pluck('stock')->all());
    }

    /** @param list<Order> $orders */
    private function race(array $orders): array
    {
        // As in LaunchInterestConcurrencyTest, never fork with an open PDO connection.
        DB::disconnect();
        $controllers = $children = $outcomes = [];
        try {
            foreach ($orders as $order) {
                $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
                $this->assertIsArray($sockets);
                [$controller, $worker] = $sockets;
                stream_set_timeout($controller, 10);
                stream_set_timeout($worker, 10);

                $pid = pcntl_fork();
                if ($pid === 0) {
                    fclose($controller);
                    foreach ($controllers as $inherited) {
                        fclose($inherited);
                    }
                    exit($this->reserveInWorker($order, $worker));
                }
                fclose($worker);
                $controllers[] = $controller;
                $this->assertNotSame(-1, $pid, 'Could not fork reservation worker.');
                $children[$order->id] = $pid;
            }
            foreach ($controllers as $controller) {
                $this->assertSame('R', fread($controller, 1), 'Worker did not reach the start barrier.');
            }
            foreach ($controllers as $controller) {
                $this->assertSame(1, fwrite($controller, 'G'));
            }
        } finally {
            foreach ($controllers as $controller) {
                fclose($controller);
            }
            foreach ($children as $orderId => $pid) {
                $outcomes[$orderId] = pcntl_waitpid($pid, $status) === $pid && pcntl_wifexited($status)
                    ? pcntl_wexitstatus($status) : -1;
            }
        }

        return $outcomes;
    }

    /** @param resource $worker */
    private function reserveInWorker(Order $order, $worker): int
    {
        try {
            DB::statement('SET SESSION innodb_lock_wait_timeout = 5');
            DB::statement('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            DB::transaction(function () use ($order, $worker): void {
                // Both checkout-like transactions must have a snapshot before either can reserve.
                // The losing worker must read current capacity rather than that older snapshot.
                Order::query()->findOrFail($order->id);
                if (fwrite($worker, 'R') !== 1 || fread($worker, 1) !== 'G') {
                    throw new RuntimeException('Reservation worker start barrier failed.');
                }

                app(ManageOrderInventoryAction::class)->reserve($order);
            });

            return 0;
        } catch (Throwable $exception) {
            if ($exception instanceof ValidationException && $exception->errors() === ['preorder' => [PreorderAvailability::EXHAUSTED]]) {
                return 2;
            }
            fwrite(STDERR, sprintf("Order %d: %s: %s\n", $order->id, $exception::class, $exception->getMessage()));

            return 1;
        }
    }
}
