<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveCustomSizeGuideAsReusableAction
{
    public function __construct(private readonly ValidateSizeGuideData $validation) {}

    public function execute(Product $model, string $name, ?array $guide = null): SizeGuide
    {
        return DB::transaction(function () use ($model, $name, $guide): SizeGuide {
            $product = Product::query()->lockForUpdate()->findOrFail($model->id);
            $raw = $guide ?? (is_array($product->size_guide) ? $product->size_guide : null);
            if (! is_array($raw) || $this->validation->isEmpty($this->validation->normalize($raw))) {
                throw ValidationException::withMessages([
                    'size_guide' => 'Preencha uma tabela de medidas personalizada antes de salvá-la como tabela reutilizável.',
                ]);
            }
            $validated = $this->validation->reusable(array_merge($raw, ['name' => $name]));
            $created = SizeGuide::query()->create([
                'name' => $validated['name'],
                'basis' => $validated['basis'],
                'instructions' => $validated['instructions'],
                'tolerance_cm' => $validated['tolerance_cm'],
                'rows' => $validated['rows'],
            ]);
            $product->update(['size_guide_id' => $created->id, 'size_guide' => null]);

            return $created;
        }, 3);
    }
}
