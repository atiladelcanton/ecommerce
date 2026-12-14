<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\LaunchInterest;
use App\Domain\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class RegisterLaunchInterestAction
{
    public function execute(string $slug, array $input): void
    {
        $data = Validator::make($input, [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'interest' => ['accepted'],
        ])->validate();

        DB::transaction(function () use ($slug, $data): void {
            $product = Product::query()->active()->where('slug', $slug)->lockForUpdate()->firstOrFail();
            abort_unless($product->availability === ProductAvailability::COMING_SOON, 404);

            LaunchInterest::query()->firstOrCreate([
                'product_id' => $product->id,
                'email' => Str::lower(trim($data['email'])),
            ], [
                'name' => $data['name'] ?? null,
                'notice_version' => LaunchInterest::NOTICE_VERSION,
                'consent_text' => LaunchInterest::CONSENT_TEXT,
            ]);
        }, 3);
    }
}
