<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Catalog\QueueLaunchNoticesAction;
use App\Domain\Catalog\Models\LaunchInterest;
use App\Domain\Settings\Models\StoreSetting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

final class SendLaunchNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $interestId, public readonly int $expectedAttempts) {}

    public function handle(): void
    {
        $interest = LaunchInterest::query()->with('product')->find($this->interestId);
        if (! $interest || ! in_array($interest->status, ['pending', 'failed'], true)
            || ! QueueLaunchNoticesAction::available($interest->product)) {
            return;
        }

        // Compare-and-set against the state observed by this worker. A crashed
        // worker leaves an ambiguous send in processing, never auto-retried.
        $claim = LaunchInterest::query()->whereKey($interest->id)->whereNull('cancelled_at');
        if ((clone $claim)->where('attempts', $this->expectedAttempts)->where('status', $interest->status)
            ->update(['status' => 'sending', 'attempts' => $this->expectedAttempts + 1]) !== 1) {
            return;
        }

        try {
            $store = StoreSetting::query()->find(StoreSetting::MAIN_ID)?->store_name ?: config('app.name');
            $product = $interest->product;
            $url = route('store.product', $product->slug);
            $cancelUrl = URL::signedRoute('store.launch-interest.cancel', $interest->id);
            if (! (clone $claim)->where('status', 'sending')->exists()) {
                return;
            }
            $sent = Mail::raw("{$store}\n\n{$product->name} está disponível para compra.\n{$url}\n\nCancelar a solicitação: {$cancelUrl}",
                fn ($message) => $message->to($interest->email)->subject('Aviso de lançamento | '.$store));
        } catch (Throwable) {
            // Transport exceptions can contain the recipient and message body.
            (clone $claim)->where('status', 'sending')->update(['status' => 'failed']);

            return;
        }

        if ($sent === null) {
            (clone $claim)->where('status', 'sending')->update(['status' => 'failed']);
        } elseif ((clone $claim)->where('status', 'sending')->update(['status' => 'sent', 'sent_at' => now()]) === 0) {
            LaunchInterest::query()->whereKey($interest->id)->where('status', 'cancelled')->update(['sent_at' => now()]);
        }
    }
}
