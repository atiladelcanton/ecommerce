<?php

declare(strict_types=1);

namespace App\Filament\Resources\SizeGuides\Pages;

use App\Filament\Resources\SizeGuides\SizeGuideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListSizeGuides extends ListRecords
{
    protected static string $resource = SizeGuideResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nova tabela de medidas')->icon('heroicon-o-plus')];
    }
}
