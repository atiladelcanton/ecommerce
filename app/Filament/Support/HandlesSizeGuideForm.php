<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Actions\Catalog\CreateSizeGuideAction;
use App\Actions\Catalog\UpdateSizeGuideAction;
use App\Domain\Catalog\Models\SizeGuide;

trait HandlesSizeGuideForm
{
    protected function saveSizeGuideForm(array $data, ?SizeGuide $sizeGuide = null): SizeGuide
    {
        return CatalogForm::submit(fn (): SizeGuide => $sizeGuide
            ? app(UpdateSizeGuideAction::class)->execute($sizeGuide, $data)
            : app(CreateSizeGuideAction::class)->execute($data));
    }
}
