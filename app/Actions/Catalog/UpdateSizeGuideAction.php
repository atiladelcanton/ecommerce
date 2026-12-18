<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\DB;

final class UpdateSizeGuideAction
{
    public function __construct(private readonly ValidateSizeGuideData $validation) {}

    public function execute(SizeGuide $model, array $data): SizeGuide
    {
        return DB::transaction(function () use ($model, $data): SizeGuide {
            $locked = SizeGuide::query()->lockForUpdate()->findOrFail($model->id);
            $locked->update($this->validation->reusable($data, $locked));

            return $locked->refresh();
        }, 3);
    }
}
