<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\RegisterLaunchInterestAction;
use App\Domain\Catalog\Models\LaunchInterest;
use App\Domain\Catalog\Models\Product;
use App\Jobs\SendLaunchNotice;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class LaunchInterestConcurrencyTest extends TestCase
{
    public function test_mysql_serializes_registration_and_claims_one_send(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql' || ! function_exists('pcntl_fork')
            || ! str_starts_with(DB::connection()->getDatabaseName(), 'noktar_commercial_test_')) {
            $this->markTestSkipped('Requires a disposable noktar_commercial_test_* MySQL schema and pcntl.');
        }

        $this->artisan('migrate')->assertSuccessful();
        $product = Product::factory()->create(['availability' => 'coming_soon']);
        $attempts = tempnam(sys_get_temp_dir(), 'launch-test-');
        try {
            $this->race(fn () => app(RegisterLaunchInterestAction::class)->execute($product->slug, [
                'email' => 'RACE@example.test', 'interest' => '1',
            ]));
            $interest = LaunchInterest::query()->where('product_id', $product->id)->sole();
            $this->assertSame('race@example.test', $interest->email);
            $product->update(['availability' => 'immediate']);
            $this->race(function () use ($interest, $attempts): void {
                Mail::shouldReceive('raw')->andReturnUsing(function () use ($attempts) {
                    file_put_contents($attempts, "send\n", FILE_APPEND | LOCK_EX);
                    usleep(150000);

                    return \Mockery::mock(SentMessage::class);
                });
                (new SendLaunchNotice($interest->id, 0))->handle();
            });
            $this->assertSame(["send\n"], file($attempts));
            $this->assertSame('sent', $interest->fresh()->status);
        } finally {
            unlink($attempts);
            $product->delete();
        }
    }

    private function race(callable $operation): void
    {
        DB::disconnect();
        $children = [];
        foreach ([1, 2] as $worker) {
            $pid = pcntl_fork();
            $this->assertGreaterThanOrEqual(0, $pid);
            if ($pid === 0) {
                try {
                    $operation();
                    exit(0);
                } catch (\Throwable $exception) {
                    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
                    exit(1);
                }
            }
            $children[] = $pid;
        }
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            $this->assertTrue(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0);
        }
    }
}
