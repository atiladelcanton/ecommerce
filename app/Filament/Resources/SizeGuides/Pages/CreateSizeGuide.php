<?php

declare(strict_types=1);

namespace App\Filament\Resources\SizeGuides\Pages;

use App\Filament\Resources\SizeGuides\SizeGuideResource;
use App\Filament\Support\HandlesSizeGuideForm;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateSizeGuide extends CreateRecord
{
    use HandlesSizeGuideForm;

    protected static string $resource = SizeGuideResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveSizeGuideForm($data);
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
