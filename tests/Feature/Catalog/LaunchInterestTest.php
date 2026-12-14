<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\ExportLaunchInterestsAction;
use App\Actions\Catalog\QueueLaunchNoticesAction;
use App\Domain\Catalog\Models\LaunchInterest;
use App\Domain\Catalog\Models\Product;
use App\Filament\Resources\LaunchInterests\LaunchInterestResource;
use App\Jobs\SendLaunchNotice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LaunchInterestTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_dialog_only_appears_after_registration(): void
    {
        $product = Product::factory()->create(['availability' => 'coming_soon']);
        $page = route('store.product', $product->slug);
        $this->get($page)->assertOk()->assertDontSee('launch-interest-confirmation-title');

        $this->post(route('store.launch-interest', $product->slug), [
            'email' => 'visitor@example.test', 'interest' => '1',
        ])->assertRedirect($page.'#avise-me');

        $this->get($page)->assertOk()
            ->assertSee('aria-labelledby="launch-interest-confirmation-title"', false)
            ->assertSee('x-init="$el.showModal()"', false)
            ->assertSee('method="dialog"', false)
            ->assertSee('O aviso não reserva unidades.');
        $this->get($page)->assertOk()->assertDontSee('launch-interest-confirmation-title');
    }

    public function test_guest_registration_validates_and_deduplicates_without_revealing_the_original(): void
    {
        $product = Product::factory()->create(['availability' => 'coming_soon']);
        $url = route('store.launch-interest', $product->slug);
        $this->postJson($url, ['email' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors(['email', 'interest']);
        $this->post($url, ['email' => '  VISITOR@example.test ', 'interest' => '1'])->assertSessionHas('launch_interest_received', true);
        $this->post($url, ['email' => 'visitor@example.test', 'name' => 'Do not overwrite', 'interest' => '1'])->assertSessionHas('launch_interest_received', true);
        $interest = LaunchInterest::query()->sole();
        $this->assertSame('visitor@example.test', $interest->email);
        $this->assertNull($interest->name);
        $this->assertSame(LaunchInterest::CONSENT_TEXT, $interest->consent_text);
        $product->update(['availability' => 'immediate']);
        $this->post($url, ['email' => 'visitor@example.test', 'interest' => '1'])->assertNotFound();
        $this->post(route('store.launch-interest', 'missing'), ['email' => 'visitor@example.test', 'interest' => '1'])->assertNotFound();
        $this->post($url, ['email' => 'visitor@example.test', 'interest' => '1'])->assertNotFound();
        $this->post($url, ['email' => 'visitor@example.test', 'interest' => '1'])->assertTooManyRequests();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_signed_cancellation_requires_post_and_is_idempotent(): void
    {
        $interest = $this->interest();
        $url = URL::signedRoute('store.launch-interest.cancel', $interest->id);
        $this->post(route('store.launch-interest.cancel', $interest->id))->assertForbidden();
        $this->get($url)->assertOk()->assertSee('Confirmar cancelamento');
        $this->assertNull($interest->fresh()->cancelled_at);
        $this->post($url)->assertRedirect($url);
        $this->post($url)->assertRedirect($url);
        $this->assertSame('cancelled', $interest->fresh()->status);
        Mail::shouldReceive('raw')->never();
        (new SendLaunchNotice($interest->id, 0))->handle();
    }

    public function test_only_authorized_admin_can_see_export_and_queue(): void
    {
        Queue::fake();
        $interest = $this->interest();
        $url = LaunchInterestResource::getUrl();
        $this->get($url)->assertRedirect();
        $this->actingAs(User::factory()->create(['admin_group_id' => null]))->get($url)->assertForbidden();
        $admin = User::factory()->create();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('visitor@example.test');
        $response = app(ExportLaunchInterestsAction::class)->execute(LaunchInterest::query());
        ob_start();
        $response->sendContent();
        $this->assertStringContainsString("'=2+3", ob_get_clean());
        app(QueueLaunchNoticesAction::class)->execute($interest->product_id);
        Queue::assertPushed(SendLaunchNotice::class, fn ($job) => $job->interestId === $interest->id);
        $interest->product->update(['availability' => 'coming_soon']);
        $this->expectException(ValidationException::class);
        app(QueueLaunchNoticesAction::class)->execute($interest->product_id);
    }

    public function test_stale_jobs_cannot_retry_a_failed_attempt_or_resend(): void
    {
        $interest = $this->interest();
        $job = new SendLaunchNotice($interest->id, 0);
        $interest->product->update(['availability' => 'coming_soon']);
        $job->handle();
        $this->assertSame('pending', $interest->fresh()->status);
        $interest->product->update(['availability' => 'immediate']);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Transport failure'));
        $job->handle();
        $job->handle();
        $this->assertSame('failed', $interest->fresh()->status);
        $this->assertNull($interest->fresh()->sent_at);
        Mail::shouldReceive('raw')->once()->andReturn(\Mockery::mock(SentMessage::class));
        $retry = new SendLaunchNotice($interest->id, 1);
        $retry->handle();
        $retry->handle();
        $this->assertSame('sent', $interest->fresh()->status);
        $this->assertNotNull($interest->fresh()->sent_at);
    }

    public function test_manual_launch_notices_require_an_eligible_preorder(): void
    {
        Queue::fake();
        $this->actingAs(User::factory()->create());
        $interest = $this->interest();
        $product = $interest->product;
        $product->update(['availability' => 'preorder', 'preorder_limit' => 1,
            'preorder_starts_at' => now()->addHour(), 'preorder_dispatch_on' => today()->addWeek()]);
        try {
            app(QueueLaunchNoticesAction::class)->execute($product->id);
            $this->fail('Scheduled preorder must not be announced as purchasable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }
        Queue::assertNothingPushed();
        $this->travel(1)->hour();
        app(QueueLaunchNoticesAction::class)->execute($product->id);
        Queue::assertPushed(SendLaunchNotice::class, fn ($job) => $job->interestId === $interest->id);
    }

    private function interest(): LaunchInterest
    {
        $product = Product::factory()->create(['availability' => 'immediate', 'stock' => 10]);

        return LaunchInterest::query()->create([
            'product_id' => $product->id, 'name' => '=2+3', 'email' => 'visitor@example.test',
            'notice_version' => LaunchInterest::NOTICE_VERSION, 'consent_text' => LaunchInterest::CONSENT_TEXT,
        ]);
    }
}
