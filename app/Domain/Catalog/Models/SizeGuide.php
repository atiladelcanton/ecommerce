<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class SizeGuide extends Model
{
    protected $fillable = ['name', 'basis', 'instructions', 'tolerance_cm', 'rows'];

    protected function casts(): array
    {
        return [
            'tolerance_cm' => 'decimal:2',
            'rows' => 'array',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function toGuideArray(): array
    {
        $tolerance = $this->tolerance_cm;

        if ($tolerance !== null) {
            $tolerance = rtrim(rtrim((string) $tolerance, '0'), '.');
        }

        return [
            'basis' => $this->basis,
            'instructions' => $this->instructions,
            'tolerance_cm' => $tolerance === '' ? null : $tolerance,
            'rows' => $this->rows ?? [],
        ];
    }
}
