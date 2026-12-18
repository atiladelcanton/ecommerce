<?php

declare(strict_types=1);

namespace App\Filament\Resources\SizeGuides;

use App\Actions\Catalog\CloneSizeGuideAction;
use App\Actions\Catalog\DeleteSizeGuideAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Catalog\Models\SizeGuide;
use App\Filament\Resources\SizeGuides\Pages\CreateSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\EditSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\ListSizeGuides;
use App\Filament\Support\CatalogForm;
use App\Filament\Support\RestrictsResourceByGroup;
use App\Filament\Support\SizeGuideForm;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

final class SizeGuideResource extends Resource
{
    use RestrictsResourceByGroup;

    protected static function permissionKey(): string
    {
        return AdminPermissions::CATALOG_PRODUCTS;
    }

    protected static ?string $model = SizeGuide::class;

    protected static ?string $modelLabel = 'tabela de medidas';

    protected static ?string $pluralModelLabel = 'Tabelas de medidas';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Identificação')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('name')->label('Nome da tabela')->required()->maxLength(255)
                        ->helperText('Use um nome único e fácil de reconhecer, como “Camiseta adulto unissex”.'),
                ]),
            Section::make('Medidas e orientações')
                ->description('As alterações feitas aqui serão refletidas nos produtos vinculados a esta tabela.')
                ->schema(SizeGuideForm::fields('', required: true)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nome')->searchable()->sortable(),
            TextColumn::make('basis')->label('Tipo de medida')->badge()
                ->formatStateUsing(fn (string $state): string => $state === 'body' ? 'Medidas corporais' : 'Medidas da peça'),
            TextColumn::make('rows')->label('Tamanhos')
                ->state(fn (SizeGuide $record): string => count($record->rows ?? []).' tamanho(s)'),
            TextColumn::make('products_count')->label('Produtos vinculados')->counts('products')->badge(),
            TextColumn::make('updated_at')->label('Atualizada em')->dateTime('d/m/Y H:i')->sortable(),
        ])->recordActions([
            EditAction::make()->iconButton()->tooltip('Editar'),
            self::cloneSizeGuideAction()->iconButton()->tooltip('Clonar tabela'),
            CatalogForm::delete(fn (SizeGuide $record) => app(DeleteSizeGuideAction::class)->execute($record))->iconButton()->tooltip('Excluir'),
        ])->defaultSort('name');
    }

    public static function cloneSizeGuideAction(): Action
    {
        return Action::make('cloneSizeGuide')->label('Clonar tabela')
            ->icon('heroicon-o-document-duplicate')
            ->action(function (SizeGuide $record, Action $action, $livewire): void {
                abort_unless(static::canCreate() && static::canView($record), 403);
                try {
                    $clone = app(CloneSizeGuideAction::class)->execute($record);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title('Não foi possível clonar a tabela')
                        ->body(collect($exception->errors())->flatten()->first() ?: 'Revise os dados e tente novamente.')->send();
                    $action->halt();

                    return;
                }
                Notification::make()->success()->title('Tabela de medidas clonada')
                    ->body('Revise o nome e as medidas da nova tabela antes de vincular aos produtos.')->send();
                $livewire->redirect(static::getUrl('edit', ['record' => $clone]));
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSizeGuides::route('/'),
            'create' => CreateSizeGuide::route('/create'),
            'edit' => EditSizeGuide::route('/{record}/edit'),
        ];
    }
}
