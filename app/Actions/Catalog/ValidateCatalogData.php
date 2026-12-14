<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Exceptions\InvalidProductPrice;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Catalog\Services\ProductPreparation;
use App\Domain\Catalog\ValueObjects\ProductPricing;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ValidateCatalogData
{
    public function category(array $data, ?Category $category = null): array
    {
        $data = $this->slug($data, $category === null);
        if (array_key_exists('image_path', $data) && $data['image_path'] === '') {
            $data['image_path'] = null;
        }

        return Validator::make($data, [
            'name' => [$category ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('categories')->ignore($category?->id)],
            'description' => ['nullable', 'string'],
            'image_path' => ['nullable', 'string', 'max:255', 'regex:~\Acategories/[a-z0-9_-]+\.(?:jpe?g|png|webp)\z~i'],
            'sort_order' => ['integer', 'between:-2147483648,2147483647'],
            'is_active' => ['boolean'],
        ], ['image_path.regex' => 'Selecione uma imagem enviada para esta categoria.'], ['image_path' => 'imagem de destaque'])->validate();
    }

    public function product(array $data, ?Product $product = null): array
    {
        $data = $this->slug($data, $product === null);
        $this->normalizeSizeGuide($data);
        if (($data['availability'] ?? null) instanceof ProductAvailability) {
            $data['availability'] = $data['availability']->value;
        }
        $required = $product ? 'sometimes' : 'required';
        $cents = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_int($value) || $value < 0) {
                $fail('O valor deve ser um inteiro não negativo em centavos.');
            }
        };
        $rules = [
            'category_id' => [$required, 'required', 'integer', Rule::exists('categories', 'id')],
            'name' => [$required, 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('products')->ignore($product?->id)],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products')->ignore($product?->id)],
            'short_description' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'size_guide' => ['nullable', 'array'],
            'size_guide.basis' => ['nullable', 'required_with:size_guide.rows,size_guide.instructions,size_guide.tolerance_cm', Rule::in(['garment', 'body'])],
            'size_guide.instructions' => ['nullable', 'string', 'max:2000'],
            'size_guide.tolerance_cm' => ['nullable', 'numeric', 'gt:0', 'max:999999.99', 'regex:/^\\d{1,6}(?:\\.\\d{1,2})?$/'],
            'size_guide.rows' => ['nullable', 'required_with:size_guide.basis,size_guide.instructions,size_guide.tolerance_cm', 'array', 'min:1', 'max:30'],
            'size_guide.rows.*.size' => ['required', 'string', 'max:40'],
            'size_guide.rows.*.measurements' => ['required', 'array', 'min:1', 'max:12'],
            'size_guide.rows.*.measurements.*.label' => ['required', 'string', 'max:80'],
            'size_guide.rows.*.measurements.*.value_cm' => ['required', 'numeric', 'gt:0', 'max:999999.99', 'regex:/^\\d{1,6}(?:\\.\\d{1,2})?$/'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:5000'],
            'youtube_url' => ['nullable', 'url', 'max:2048', 'regex:~^https?://(?:www\.)?(?:youtube\.com|youtu\.be)/~i'],
            'availability' => [$required, 'required', Rule::enum(ProductAvailability::class)],
            'preparation_days' => ProductPreparation::RULES,
            'preorder_starts_at' => ['nullable', 'date_format:Y-m-d H:i:s,Y-m-d H:i'],
            'preorder_ends_at' => ['nullable', 'date_format:Y-m-d H:i:s,Y-m-d H:i'],
            'preorder_dispatch_on' => ['nullable', 'date_format:Y-m-d'],
            'preorder_limit' => ['nullable', 'integer', 'between:1,4294967295'],
            'preorder_unlimited' => ['boolean'],
            'cost_price' => [$required, 'required', $cents],
            'price' => [$required, 'required', $cents],
            'promotional_price' => ['nullable', $cents],
            'stock' => ['nullable', 'integer', 'between:0,4294967295'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'whatsapp_quote_enabled' => ['boolean'],
            'weight' => ['nullable', 'numeric', 'between:0,999999999.999'],
        ];
        foreach (['height', 'width', 'length'] as $dimension) {
            $rules[$dimension] = ['nullable', 'numeric', 'between:0,9999999999.99'];
        }
        $validator = Validator::make($data, $rules, [
            'size_guide.basis.required_with' => 'Escolha se a tabela informa medidas da peça ou medidas corporais.',
            'size_guide.rows.required_with' => 'Adicione pelo menos um tamanho e suas medidas.',
            'size_guide.rows.min' => 'Adicione pelo menos um tamanho e suas medidas.',
            'size_guide.rows.*.size.required' => 'Informe o tamanho desta linha.',
            'size_guide.rows.*.measurements.min' => 'Adicione pelo menos uma medida para cada tamanho.',
            'size_guide.rows.*.measurements.*.label.required' => 'Informe o nome da medida.',
            'size_guide.rows.*.measurements.*.value_cm.required' => 'Informe o valor da medida em centímetros.',
            'size_guide.rows.*.measurements.*.value_cm.numeric' => 'Informe um valor numérico em centímetros.',
            'size_guide.rows.*.measurements.*.value_cm.gt' => 'A medida deve ser maior que zero.',
            'size_guide.rows.*.measurements.*.value_cm.regex' => 'Use no máximo duas casas decimais para a medida em centímetros.',
            'size_guide.tolerance_cm.numeric' => 'Informe a tolerância em centímetros.',
            'size_guide.tolerance_cm.gt' => 'A tolerância deve ser maior que zero.',
            'size_guide.tolerance_cm.regex' => 'Use no máximo duas casas decimais para a tolerância.',
        ], [
            'size_guide.basis' => 'tipo das medidas',
            'size_guide.instructions' => 'instruções de medição',
            'size_guide.tolerance_cm' => 'tolerância em centímetros',
            'size_guide.rows.*.size' => 'tamanho',
            'size_guide.rows.*.measurements.*.label' => 'nome da medida',
            'size_guide.rows.*.measurements.*.value_cm' => 'valor em centímetros',
        ]);
        $validator->after(function ($validator) use ($data): void {
            $seenSizes = [];
            foreach ($data['size_guide']['rows'] ?? [] as $rowIndex => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $size = trim((string) ($row['size'] ?? ''));
                $sizeKey = mb_strtolower($size);
                if ($size !== '' && isset($seenSizes[$sizeKey])) {
                    $validator->errors()->add("size_guide.rows.$rowIndex.size", 'Não repita o mesmo tamanho na tabela.');
                }
                if ($size !== '') {
                    $seenSizes[$sizeKey] = true;
                }

                $seenLabels = [];
                foreach ($row['measurements'] ?? [] as $measurementIndex => $measurement) {
                    if (! is_array($measurement)) {
                        continue;
                    }
                    $label = trim((string) ($measurement['label'] ?? ''));
                    $labelKey = mb_strtolower($label);
                    if ($label !== '' && isset($seenLabels[$labelKey])) {
                        $validator->errors()->add("size_guide.rows.$rowIndex.measurements.$measurementIndex.label", 'Não repita o nome da medida para o mesmo tamanho.');
                    }
                    if ($label !== '') {
                        $seenLabels[$labelKey] = true;
                    }
                }
            }
        });
        $validated = $validator->validate();
        if (($validated['preorder_unlimited'] ?? false) && ! array_key_exists('preorder_limit', $validated)) {
            $validated['preorder_limit'] = null;
        }
        app(PreorderAvailability::class)->assertConfiguration($validated, $product);
        $promotion = array_key_exists('promotional_price', $validated) ? $validated['promotional_price'] : $product?->promotional_price;
        try {
            new ProductPricing($validated['price'] ?? $product->price, $promotion);
        } catch (InvalidProductPrice $exception) {
            throw ValidationException::withMessages([$exception->field => $exception->getMessage()]);
        }

        return $validated;
    }

    private function normalizeSizeGuide(array &$data): void
    {
        if (! array_key_exists('size_guide', $data) || ! is_array($data['size_guide'])) {
            return;
        }

        $guide = $data['size_guide'];
        foreach (['basis', 'instructions', 'tolerance_cm'] as $field) {
            if (is_string($guide[$field] ?? null)) {
                $guide[$field] = trim($guide[$field]);
            }
            if (blank($guide[$field] ?? null)) {
                $guide[$field] = null;
            }
        }
        if (is_int($guide['tolerance_cm'] ?? null) || is_float($guide['tolerance_cm'] ?? null)) {
            $guide['tolerance_cm'] = (string) $guide['tolerance_cm'];
        }

        $rows = $guide['rows'] ?? [];
        if (is_array($rows)) {
            $rows = array_filter($rows, static function (mixed $row): bool {
                if (! is_array($row)) {
                    return true;
                }

                return filled($row['size'] ?? null) || filled($row['measurements'] ?? null);
            });
            foreach ($rows as &$row) {
                if (! is_array($row) || ! is_array($row['measurements'] ?? null)) {
                    continue;
                }
                $row['measurements'] = array_values(array_filter($row['measurements'], static function (mixed $measurement): bool {
                    if (! is_array($measurement)) {
                        return true;
                    }

                    return filled($measurement['label'] ?? null) || filled($measurement['value_cm'] ?? null);
                }));
                foreach ($row['measurements'] as &$measurement) {
                    if (is_array($measurement) && (is_int($measurement['value_cm'] ?? null) || is_float($measurement['value_cm'] ?? null))) {
                        $measurement['value_cm'] = (string) $measurement['value_cm'];
                    }
                }
                unset($measurement);
            }
            unset($row);
            $guide['rows'] = array_values($rows);
        }

        if (($guide['rows'] ?? []) === [] && blank($guide['basis'] ?? null)
            && blank($guide['instructions'] ?? null) && blank($guide['tolerance_cm'] ?? null)) {
            $data['size_guide'] = null;

            return;
        }

        $data['size_guide'] = $guide;
    }

    private function slug(array $data, bool $creating): array
    {
        if (($creating && ! isset($data['slug'])) || (array_key_exists('slug', $data) && ($data['slug'] === null || $data['slug'] === ''))) {
            $data['slug'] = Str::slug(is_string($data['name'] ?? null) ? $data['name'] : '');
        }

        return $data;
    }
}
