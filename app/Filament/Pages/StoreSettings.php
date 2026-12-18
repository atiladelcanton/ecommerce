<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\Settings\UpdateStoreSettingsAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Settings\Models\StoreSetting;
use App\Filament\Support\CatalogForm;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class StoreSettings extends Page
{
    protected static ?string $title = 'Configurações da loja';

    protected static ?string $slug = 'store-settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Configurações';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::SETTINGS_STORE);
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
        $settings = StoreSetting::query()->find(StoreSetting::MAIN_ID);
        $this->form->fill($settings?->toArray() ?? [
            'show_phone' => true,
            'show_whatsapp' => true,
            'show_email' => true,
            'show_address' => true,
            'show_cnpj' => true,
            'show_social_links' => true,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(1)->components([
            Section::make('Identidade')->columns(['default' => 1, 'lg' => 3])->schema([
                TextInput::make('store_name')->label('Nome da loja')->required()->maxLength(255),
                TextInput::make('legal_name')->label('Razão social')->maxLength(255),
                TextInput::make('state_register')->label('Inscrição Estadual')->maxLength(40),
                TextInput::make('economic_activity_code')->label('CNAE')->maxLength(20),
                TextInput::make('cnpj')->label('CNPJ')->maxLength(20),
            ]),
            Section::make('Identidade visual')
                ->description('Personalize a marca da sua loja. A escolha do tema é feita em Configurações → Temas da loja. As cores e o logotipo são configurados aqui.')
                ->columns(['default' => 1, 'lg' => 3])
                ->schema([
                    FileUpload::make('logo_path')->label('Logotipo da loja')->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->disk('public')->directory('store/branding')->visibility('public')->maxSize(5120)
                        ->preventFilePathTampering(allowFilePathUsing: static fn (string $file): bool => StoreSetting::query()->whereKey(StoreSetting::MAIN_ID)->where('logo_path', $file)->exists())
                        ->helperText('JPG, PNG ou WebP, até 5 MB. Preferencialmente imagem horizontal com fundo transparente. Ao remover, o nome da loja aparece no lugar da imagem, tanto no site quanto no painel administrativo.')
                        ->columnSpanFull(),
                    ColorPicker::make('color_primary')->label('Cor primária')
                        ->helperText('Destaques, links, ícones e promoções. Deixe vazio para usar a cor original do template.'),
                    ColorPicker::make('color_secondary')->label('Cor secundária')
                        ->helperText('Faixas superiores e elementos de apoio. Deixe vazio para usar a cor original.'),
                    ColorPicker::make('color_button')->label('Cor dos botões')
                        ->helperText('Botões de compra e ações principais. O texto recebe contraste automático.'),
                ]),
            Section::make('Contato')->columns(['default' => 1, 'lg' => 3])->schema([
                TextInput::make('phone')->label('Telefone')->type('tel')->inputMode('tel')->maxLength(30),
                TextInput::make('whatsapp')->label('WhatsApp')->type('tel')->inputMode('tel')->maxLength(30)->helperText('Inclua código do país e DDD.'),
                TextInput::make('email')->label('E-mail')->email()->maxLength(255),
            ]),
            Section::make('Endereço')->columns(['default' => 1, 'lg' => 3])->schema([
                TextInput::make('zip_code')->label('CEP')->maxLength(9)->placeholder('00000-000'),
                TextInput::make('street')->label('Logradouro')->maxLength(255),
                TextInput::make('number')->label('Número')->maxLength(30),
                TextInput::make('complement')->label('Complemento')->maxLength(255),
                TextInput::make('neighborhood')->label('Bairro')->maxLength(255),
                TextInput::make('city')->label('Cidade')->maxLength(255),
                TextInput::make('state')->label('UF')->maxLength(2)->placeholder('SP'),
            ]),
            Section::make('Redes sociais')->columns(['default' => 1, 'lg' => 3])->schema([
                TextInput::make('instagram_url')->label('Instagram')->url()->maxLength(2048),
                TextInput::make('facebook_url')->label('Facebook')->url()->maxLength(2048),
                TextInput::make('youtube_url')->label('YouTube')->url()->maxLength(2048),
            ]),
            Section::make('Exibição no site')
                ->description('Escolha quais informações preenchidas aparecem na loja pública. Desativar uma opção não apaga o dado nem altera o frete, documentos fiscais ou o painel.')
                ->columns(['default' => 1, 'lg' => 3])
                ->schema([
                    Toggle::make('show_phone')->label('Exibir telefone')->default(true),
                    Toggle::make('show_whatsapp')->label('Exibir WhatsApp')->default(true),
                    Toggle::make('show_email')->label('Exibir e-mail')->default(true),
                    Toggle::make('show_address')->label('Exibir endereço')->default(true)
                        ->helperText('Oculta o endereço público no contato e no rodapé; mantém o endereço da loja e o CEP de origem do frete.'),
                    Toggle::make('show_cnpj')->label('Exibir CNPJ')->default(true),
                    Toggle::make('show_social_links')->label('Exibir redes sociais')->default(true),
                ]),
            Section::make('SEO')->schema([
                TextInput::make('seo_title')->label('Título SEO')->maxLength(255),
                Textarea::make('seo_description')->label('Descrição SEO')->maxLength(5000)->columnSpanFull(),
            ]),
            Section::make('Blog')
                ->description('Ative a área de conteúdos do site e escolha se deseja destacar as postagens na página inicial.')
                ->schema([
                    Toggle::make('blog_enabled')->label('Ativar blog no e-commerce')
                        ->helperText('Mostra o link Blog nos menus e permite acesso às postagens publicadas. Desativado: /blog retorna página não encontrada.')
                        ->default(false)->live(),
                    Toggle::make('blog_show_on_home')->label('Exibir "Últimas do Blog" na página inicial')
                        ->helperText('Opção independente: só aparece quando o blog também está ativo e existem postagens publicadas.')
                        ->default(false),
                ]),
            Section::make('Frete')->schema([
                TextInput::make('shipping_origin_zip_code')->label('CEP de origem')->maxLength(9)->placeholder('00000-000'),
                TextInput::make('preparation_days')->label('Prazo padrão de preparação (dias úteis)')->integer()->minValue(0)->maxValue(365)
                    ->helperText('Contado após a confirmação do pagamento. Não inclui transporte. Vazio significa não configurado; zero significa sem preparação.'),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $data = $this->form->getState();
        $settings = CatalogForm::submit(fn (): StoreSetting => app(UpdateStoreSettingsAction::class)->execute($data));
        $this->form->fill($settings->toArray());
        Notification::make()->success()->title('Configurações salvas')->send();
    }
}
