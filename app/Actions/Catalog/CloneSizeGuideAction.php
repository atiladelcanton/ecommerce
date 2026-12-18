<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\DB;

final class CloneSizeGuideAction
{
    public function execute(SizeGuide $model): SizeGuide
    {
        return DB::transaction(function () use ($model): SizeGuide {
            $original = SizeGuide::query()->lockForUpdate()->findOrFail($model->id);

            return SizeGuide::query()->create([
                'name' => $this->copyName($original->name),
                'basis' => $original->basis,
                'instructions' => $original->instructions,
                'tolerance_cm' => $original->tolerance_cm,
                'rows' => $original->rows ?? [],
            ]);
        }, 3);
    }

    private function copyName(string $originalName): string
    {
        $candidate = $this->candidate($originalName, ' — Cópia');
        if (! SizeGuide::query()->where('name', $candidate)->exists()) {
            return $candidate;
        }
        for ($number = 2; ; $number++) {
            $candidate = $this->candidate($originalName, ' — Cópia ('.$number.')');
            if (! SizeGuide::query()->where('name', $candidate)->exists()) {
                return $candidate;
            }
        }
    }

    private function candidate(string $originalName, string $suffix): string
    {
        return mb_substr($originalName, 0, max(0, 255 - mb_strlen($suffix))).$suffix;
    }
}
