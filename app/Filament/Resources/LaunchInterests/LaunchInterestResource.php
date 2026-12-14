<?php

declare(strict_types=1);

namespace App\Filament\Resources\LaunchInterests;

use App\Domain\Access\AdminPermissions;
use App\Domain\Catalog\Models\LaunchInterest;
use App\Filament\Resources\LaunchInterests\Pages\ListLaunchInterests;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class LaunchInterestResource extends Resource
{
    protected static ?string $model = LaunchInterest::class;

    protected static ?string $pluralModelLabel = 'Interessados no lançamento';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo';

    public static function canViewAny(): bool
    {
        return AdminPermissions::check(AdminPermissions::CATALOG_LAUNCH_INTERESTS);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('product.name')->label('Produto'),
            TextColumn::make('name')->label('Nome')->searchable(),
            TextColumn::make('email')->label('E-mail')->searchable(),
            TextColumn::make('status')->label('Estado')->badge()->formatStateUsing(fn ($state) => LaunchInterest::STATUSES[$state]),
            TextColumn::make('created_at')->label('Cadastro')->dateTime('d/m/Y H:i')->sortable(),
            TextColumn::make('sent_at')->label('Envio')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([
            SelectFilter::make('product_id')->label('Produto')->relationship('product', 'name')->searchable(),
            SelectFilter::make('status')->label('Estado')->options(LaunchInterest::STATUSES),
        ])->recordActions([
            Action::make('cancelInterest')->label('Cancelar solicitação')->requiresConfirmation()
                ->modalDescription('Confirme a identidade do solicitante pelo canal de atendimento antes de cancelar.')
                ->authorize(fn () => self::canViewAny())
                ->visible(fn (LaunchInterest $record) => ! $record->cancelled_at)
                ->action(function (LaunchInterest $record): void {
                    abort_unless(self::canViewAny(), 403);
                    $record->cancel();
                }),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListLaunchInterests::route('/')];
    }
}
