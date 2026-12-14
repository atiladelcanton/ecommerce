<?php

declare(strict_types=1);

namespace App\Filament\Resources\LaunchInterests\Pages;

use App\Actions\Catalog\ExportLaunchInterestsAction;
use App\Actions\Catalog\QueueLaunchNoticesAction;
use App\Domain\Catalog\Models\Product;
use App\Filament\Resources\LaunchInterests\LaunchInterestResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Illuminate\Validation\ValidationException;

final class ListLaunchInterests extends ListRecords
{
    protected static string $resource = LaunchInterestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Exportar resultados (CSV)')
                ->authorize(fn () => LaunchInterestResource::canViewAny())
                ->action(fn () => app(ExportLaunchInterestsAction::class)->execute($this->getFilteredTableQuery())),
            Action::make('notifyLaunch')->label('Notificar lançamento')->requiresConfirmation()
                ->authorize(fn () => LaunchInterestResource::canViewAny())
                ->modalDescription('Confirme o envio para os interessados pendentes do produto. Falhas anteriores também serão tentadas novamente: confira antes se o provedor não aceitou a mensagem.')
                ->schema([Section::make('Produto a notificar')->schema([
                    Select::make('product_id')->label('Produto')->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search) => Product::query()->active()->where('name', 'like', '%'.$search.'%')->limit(30)->pluck('name', 'id'))
                        ->getOptionLabelUsing(fn ($value) => Product::query()->find($value)?->name),
                ])])->action(function (array $data): void {
                    try {
                        app(QueueLaunchNoticesAction::class)->execute((int) $data['product_id']);
                    } catch (ValidationException $exception) {
                        Notification::make()->warning()->title($exception->validator->errors()->first())->send();

                        return;
                    }
                    Notification::make()->success()->title('Processamento solicitado')->send();
                }),
        ];
    }
}
