<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class ValidateSizeGuideData
{
    public function normalize(array $guide): array
    {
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
            $rows = array_values($rows);
        }

        return [
            'basis' => $guide['basis'] ?? null,
            'instructions' => $guide['instructions'] ?? null,
            'tolerance_cm' => $guide['tolerance_cm'] ?? null,
            'rows' => $rows,
        ];
    }

    public function isEmpty(array $guide): bool
    {
        return ($guide['rows'] ?? []) === [] && blank($guide['basis'] ?? null)
            && blank($guide['instructions'] ?? null) && blank($guide['tolerance_cm'] ?? null);
    }

    public function productGuide(array $data): ?array
    {
        if (! array_key_exists('size_guide', $data) || ! is_array($data['size_guide'])) {
            return null;
        }
        $guide = $this->normalize($data['size_guide']);

        return $this->isEmpty($guide) ? null : $guide;
    }

    public function reusable(array $data, ?SizeGuide $sizeGuide = null): array
    {
        $data = array_merge($data, $this->normalize($data));
        $rules = array_merge([
            'name' => ['required', 'string', 'max:255', Rule::unique('size_guides', 'name')->ignore($sizeGuide?->id)],
        ], $this->rules('', true));
        $validator = Validator::make($data, $rules, $this->messages(''), $this->attributes(''));
        $validator->after(function ($validator) use ($data): void {
            $this->validateRowUniqueness($validator, $data, '');
        });

        return $validator->validate();
    }

    public function rules(string $prefix = 'size_guide', bool $required = false): array
    {
        $path = $prefix === '' ? '' : $prefix.'.';
        $p = $path;

        return [
            $p.'basis' => array_values(array_filter([
                'nullable',
                $required ? 'required' : null,
                'required_with:'.$p.'rows,'.$p.'instructions,'.$p.'tolerance_cm',
                Rule::in(['garment', 'body']),
            ])),
            $p.'instructions' => ['nullable', 'string', 'max:2000'],
            $p.'tolerance_cm' => ['nullable', 'numeric', 'gt:0', 'max:999999.99', 'regex:/^\\d{1,6}(?:\\.\\d{1,2})?$/'],
            $p.'rows' => array_values(array_filter([
                'nullable',
                $required ? 'required' : null,
                'required_with:'.$p.'basis,'.$p.'instructions,'.$p.'tolerance_cm',
                'array', 'min:1', 'max:30',
            ])),
            $p.'rows.*.size' => ['required', 'string', 'max:40'],
            $p.'rows.*.measurements' => ['required', 'array', 'min:1', 'max:12'],
            $p.'rows.*.measurements.*.label' => ['required', 'string', 'max:80'],
            $p.'rows.*.measurements.*.value_cm' => ['required', 'numeric', 'gt:0', 'max:999999.99', 'regex:/^\\d{1,6}(?:\\.\\d{1,2})?$/'],
        ];
    }

    public function messages(string $prefix = 'size_guide'): array
    {
        $p = $prefix === '' ? '' : $prefix.'.';

        return [
            $p.'basis.required_with' => 'Escolha se a tabela informa medidas da peça ou medidas corporais.',
            $p.'rows.required_with' => 'Adicione pelo menos um tamanho e suas medidas.',
            $p.'rows.min' => 'Adicione pelo menos um tamanho e suas medidas.',
            $p.'rows.*.size.required' => 'Informe o tamanho desta linha.',
            $p.'rows.*.measurements.min' => 'Adicione pelo menos uma medida para cada tamanho.',
            $p.'rows.*.measurements.*.label.required' => 'Informe o nome da medida.',
            $p.'rows.*.measurements.*.value_cm.required' => 'Informe o valor da medida em centímetros.',
            $p.'rows.*.measurements.*.value_cm.numeric' => 'Informe um valor numérico em centímetros.',
            $p.'rows.*.measurements.*.value_cm.gt' => 'A medida deve ser maior que zero.',
            $p.'rows.*.measurements.*.value_cm.regex' => 'Use no máximo duas casas decimais para a medida em centímetros.',
            $p.'tolerance_cm.numeric' => 'Informe a tolerância em centímetros.',
            $p.'tolerance_cm.gt' => 'A tolerância deve ser maior que zero.',
            $p.'tolerance_cm.regex' => 'Use no máximo duas casas decimais para a tolerância.',
        ];
    }

    public function attributes(string $prefix = 'size_guide'): array
    {
        $p = $prefix === '' ? '' : $prefix.'.';

        return [
            $p.'basis' => 'tipo das medidas',
            $p.'instructions' => 'instruções de medição',
            $p.'tolerance_cm' => 'tolerância em centímetros',
            $p.'rows.*.size' => 'tamanho',
            $p.'rows.*.measurements.*.label' => 'nome da medida',
            $p.'rows.*.measurements.*.value_cm' => 'valor em centímetros',
        ];
    }

    public function validateRowUniqueness($validator, ?array $guide, string $prefix = 'size_guide'): void
    {
        $p = $prefix === '' ? '' : $prefix.'.';
        $seenSizes = [];
        foreach ($guide['rows'] ?? [] as $rowIndex => $row) {
            if (! is_array($row)) {
                continue;
            }
            $size = trim((string) ($row['size'] ?? ''));
            $sizeKey = mb_strtolower($size);
            if ($size !== '' && isset($seenSizes[$sizeKey])) {
                $validator->errors()->add($p."rows.$rowIndex.size", 'Não repita o mesmo tamanho na tabela.');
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
                    $validator->errors()->add($p."rows.$rowIndex.measurements.$measurementIndex.label", 'Não repita o nome da medida para o mesmo tamanho.');
                }
                if ($label !== '') {
                    $seenLabels[$labelKey] = true;
                }
            }
        }
    }
}
