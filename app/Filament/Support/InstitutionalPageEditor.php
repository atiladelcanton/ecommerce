<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Actions\Settings\GetInstitutionalPageAction;
use App\Actions\Settings\SaveInstitutionalPageAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Settings\Models\InstitutionalPage;
use App\Support\Catalog\ProductDescription;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Editor compartilhado das páginas institucionais.
 *
 * Cada página pública é uma subclasse com chave estável. Isso evita um
 * gerenciador ilimitado de páginas e mantém a estrutura pronta para as
 * próximas políticas (trocas, privacidade etc.).
 */
abstract class InstitutionalPageEditor extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Conteúdo da loja';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.institutional-page';

    public ?array $data = [];

    public ?string $lastUpdatedAt = null;

    abstract protected static function pageKey(): string;

    abstract protected static function publicRouteName(): string;

    /** @return array{title: ?string, content: ?string, seo_title: ?string, seo_description: ?string} */
    abstract protected function defaultData(): array;

    public function publicUrl(): string
    {
        return route(static::publicRouteName());
    }

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::CONTENT_INSTITUTIONAL);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $page = app(GetInstitutionalPageAction::class)->execute(static::pageKey());

        $this->form->fill($page ? [
            'title' => $page->title,
            'content' => $page->content,
            'seo_title' => $page->seo_title,
            'seo_description' => $page->seo_description,
        ] : $this->defaultData());

        $this->lastUpdatedAt = $page?->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(1)->components([
            Section::make('Conteúdo da página')
                ->description('O texto abaixo é exibido na página pública após salvar.')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('title')->label('Título público')->required()->maxLength(255)->columnSpanFull(),
                    RichEditor::make('content')->label('Conteúdo institucional')->columnSpanFull()
                        ->toolbarButtons([
                            ['h2', 'h3', 'h4', 'bold', 'italic', 'underline', 'strike'],
                            ['bulletList', 'orderedList', 'blockquote', 'link'],
                            ['undo', 'redo'],
                        ])
                        ->formatStateUsing(fn (mixed $state): string => ProductDescription::html($state))
                        ->dehydrateStateUsing(fn (mixed $state): string => ProductDescription::html($state))
                        ->helperText('Use títulos, parágrafos, listas e links. Scripts, estilos, imagens e HTML arbitrário são removidos por segurança.'),
                ]),
            Section::make('Otimização para buscadores (SEO)')
                ->description('Opcional. Sem estes campos, usamos o título público e a descrição padrão da loja.')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('seo_title')->label('Título SEO')->maxLength(255)
                        ->helperText('Recomendado: até 60 caracteres.'),
                    Textarea::make('seo_description')->label('Descrição SEO')->rows(3)->maxLength(500)
                        ->helperText('Recomendado: até 160 caracteres.'),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $page = CatalogForm::submit(
            fn (): InstitutionalPage => app(SaveInstitutionalPageAction::class)->execute(static::pageKey(), $data),
        );

        $this->form->fill([
            'title' => $page->title,
            'content' => $page->content,
            'seo_title' => $page->seo_title,
            'seo_description' => $page->seo_description,
        ]);
        $this->lastUpdatedAt = $page->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i');

        Notification::make()->success()->title('Conteúdo salvo')->send();
    }
}
