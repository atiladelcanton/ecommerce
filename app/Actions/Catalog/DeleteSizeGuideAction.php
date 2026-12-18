<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteSizeGuideAction
{
    public function execute(SizeGuide $model): void
    {
        DB::transaction(function () use ($model): void {
            $locked = SizeGuide::query()->lockForUpdate()->findOrFail($model->id);
            $count = $locked->products()->lockForUpdate()->count();
            if ($count > 0) {
                throw ValidationException::withMessages([
                    'size_guide' => "Não é possível excluir esta tabela de medidas porque ela está vinculada a {$count} produto(s). Desvincule os produtos antes de excluir.",
                ]);
            }
            $locked->delete();
        }, 3);
    }
}
