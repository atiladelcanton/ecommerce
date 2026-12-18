<?php

declare(strict_types=1);

namespace App\Filament\Resources\SizeGuides\Pages;

use App\Actions\Catalog\DeleteSizeGuideAction;
use App\Filament\Resources\SizeGuides\SizeGuideResource;
use App\Filament\Support\CatalogForm;
use App\Filament\Support\HandlesSizeGuideForm;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditSizeGuide extends EditRecord
{
    use HandlesSizeGuideForm;

    protected static string $resource = SizeGuideResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->saveSizeGuideForm($data, $record);
    }

    public function getSubheading(): ?string
    {
        $count = $this->getRecord()->products()->count();
        if ($count === 0) {
            return 'Esta tabela ainda não está vinculada a produtos.';
        }

        return "Esta tabela está vinculada a {$count} produto(s). Alterações nas medidas serão refletidas nesses produtos.";
    }

    protected function getHeaderActions(): array
    {
        return [
            SizeGuideResource::cloneSizeGuideAction(),
            CatalogForm::delete(fn (Model $record) => app(DeleteSizeGuideAction::class)->execute($record)),
        ];
    }
}
