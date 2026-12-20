<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

use App\Actions\Analytics\GenerateAnalyticsCampaignLinkAction;
use App\Actions\Analytics\SaveAnalyticsCampaignAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Analytics\Models\AnalyticsCampaign;
use App\Domain\Analytics\Models\AnalyticsCampaignLink;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Campaigns extends Page
{
    protected static ?string $title = 'Campanhas';

    protected static ?string $navigationLabel = 'Campanhas';

    protected static ?string $slug = 'analytics-campanhas';

    protected static string|\UnitEnum|null $navigationGroup = 'Analytics';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.analytics.campaigns';

    public ?array $campaignData = [];

    public ?array $linkData = [];

    public ?int $selectedCampaignId = null;

    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
        $this->from = now((string) config('app.timezone'))->subDays(29)->toDateString();
        $this->to = now((string) config('app.timezone'))->toDateString();
        $this->campaignForm->fill(['status' => 'active']);
        $this->linkForm->fill(['destination_type' => 'home', 'channel' => 'instagram', 'placement' => 'stories']);
    }

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::ANALYTICS_CAMPAIGNS);
    }

    public function campaignForm(Schema $schema): Schema
    {
        return $schema->statePath('campaignData')->components([
            Section::make('Informações da campanha')->columns(['default' => 1, 'lg' => 2])->schema([
                TextInput::make('name')->label('Nome da campanha')->required()->maxLength(120),
                Select::make('status')->label('Status')->options(['active' => 'Ativa', 'archived' => 'Arquivada'])->required(),
                Textarea::make('description')->label('Descrição (opcional)')->rows(2)->columnSpanFull(),
                DatePicker::make('starts_at')->label('Data de início')->native(false),
                DatePicker::make('ends_at')->label('Data de término')->native(false),
            ]),
        ]);
    }

    public function linkForm(Schema $schema): Schema
    {
        return $schema->statePath('linkData')->components([
            Section::make('Novo link de divulgação')->description('O link aponta direto para a vitrine. Os parâmetros de acompanhamento são incluídos automaticamente.')
                ->columns(['default' => 1, 'lg' => 2])->schema([
                    Select::make('destination_type')->label('Destino')->options([
                        'home' => 'Página inicial', 'product' => 'Produto', 'category' => 'Categoria', 'catalog' => 'Catálogo de produtos',
                        'about' => 'Quem somos', 'exchange' => 'Trocas e devoluções', 'privacy' => 'Privacidade', 'custom' => 'Outra página pública / URL da loja',
                    ])->live()->required(),
                    Select::make('product_id')->label('Produto')->searchable()->getSearchResultsUsing(fn (string $search): array => Product::query()
                        ->where('is_active', true)->where('name', 'like', '%'.$search.'%')->limit(30)->pluck('name', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Product::query()->find($value)?->name)
                        ->visible(fn ($get): bool => $get('destination_type') === 'product')->required(fn ($get): bool => $get('destination_type') === 'product'),
                    Select::make('category_id')->label('Categoria')->searchable()->getSearchResultsUsing(fn (string $search): array => Category::query()
                        ->where('is_active', true)->where('name', 'like', '%'.$search.'%')->limit(30)->pluck('name', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Category::query()->find($value)?->name)
                        ->visible(fn ($get): bool => $get('destination_type') === 'category')->required(fn ($get): bool => $get('destination_type') === 'category'),
                    TextInput::make('custom_url')->label('URL pública da loja')->url()->maxLength(2048)
                        ->visible(fn ($get): bool => $get('destination_type') === 'custom')->required(fn ($get): bool => $get('destination_type') === 'custom'),
                    Select::make('channel')->label('Canal')->options([
                        'instagram' => 'Instagram', 'facebook' => 'Facebook', 'whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok',
                        'youtube' => 'YouTube', 'email' => 'E-mail', 'telegram' => 'Telegram', 'sites-parceiros' => 'Sites parceiros', 'outro' => 'Canal personalizado',
                    ])->live()->required(),
                    TextInput::make('custom_channel')->label('Nome do canal')->maxLength(80)
                        ->visible(fn ($get): bool => $get('channel') === 'outro')->required(fn ($get): bool => $get('channel') === 'outro'),
                    Select::make('placement')->label('Local ou formato')->options(fn ($get): array => self::placementOptions((string) $get('channel')))->required(),
                    TextInput::make('content')->label('Identificação do conteúdo (opcional)')->maxLength(80)
                        ->helperText('Por exemplo, “coleção verão”. Se deixar vazio, será usado o local ou formato.'),
                ]),
        ]);
    }

    public function saveCampaign(): void
    {
        abort_unless(self::canAccess(), 403);
        $data = $this->campaignForm->getState();
        validator($data, [
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', 'in:active,archived'],
        ], ['ends_at.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.'])->validate();
        $campaign = app(SaveAnalyticsCampaignAction::class)->execute($data, $this->selectedCampaignId
            ? AnalyticsCampaign::query()->findOrFail($this->selectedCampaignId) : null);
        $this->selectedCampaignId = $campaign->id;
        $this->campaignForm->fill($campaign->only(['name', 'description', 'starts_at', 'ends_at', 'status']));
        Notification::make()->success()->title('Campanha salva')->send();
    }

    public function editCampaign(int $id): void
    {
        abort_unless(self::canAccess(), 403);
        $campaign = AnalyticsCampaign::query()->with('links')->findOrFail($id);
        $this->selectedCampaignId = $campaign->id;
        $this->campaignForm->fill($campaign->only(['name', 'description', 'starts_at', 'ends_at', 'status']));
    }

    public function newCampaign(): void
    {
        abort_unless(self::canAccess(), 403);
        $this->selectedCampaignId = null;
        $this->campaignForm->fill(['status' => 'active']);
    }

    public function generateLink(): void
    {
        abort_unless(self::canAccess(), 403);
        if ($this->selectedCampaignId === null) {
            throw ValidationException::withMessages(['linkData' => 'Salve a campanha antes de criar um link.']);
        }
        $campaign = AnalyticsCampaign::query()->findOrFail($this->selectedCampaignId);
        $data = $this->linkForm->getState();
        validator($data, [
            'destination_type' => ['required', 'in:home,product,category,catalog,about,exchange,privacy,custom'],
            'product_id' => ['required_if:destination_type,product', 'nullable', 'integer', 'exists:products,id'],
            'category_id' => ['required_if:destination_type,category', 'nullable', 'integer', 'exists:categories,id'],
            'custom_url' => ['required_if:destination_type,custom', 'nullable', 'string', 'max:2048'],
            'channel' => ['required', 'string'], 'placement' => ['required', 'string'],
            'content' => ['nullable', 'string', 'max:80', 'regex:/\A[\pL\pM0-9 _.-]*\z/u'],
            'custom_channel' => ['required_if:channel,outro', 'nullable', 'string', 'max:80'],
        ])->validate();
        $link = app(GenerateAnalyticsCampaignLinkAction::class)->execute($campaign, $data);
        $this->dispatch('campaign-link-created', url: $link->destination_url);
        Notification::make()->success()->title('Link pronto para compartilhar')->send();
    }

    public function archiveCampaign(int $id): void
    {
        abort_unless(self::canAccess(), 403);
        AnalyticsCampaign::query()->whereKey($id)->update(['status' => 'archived', 'updated_at' => now()]);
        if ($this->selectedCampaignId === $id) {
            $this->campaignForm->fill(array_replace($this->campaignForm->getState(), ['status' => 'archived']));
        }
    }

    public function archiveLink(int $id): void
    {
        abort_unless(self::canAccess(), 403);
        AnalyticsCampaignLink::query()->whereKey($id)->update(['status' => 'archived', 'updated_at' => now()]);
    }

    public function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $campaigns = AnalyticsCampaign::query()->withCount('links')->orderByDesc('updated_at')->get();
        $campaign = $this->selectedCampaignId ? AnalyticsCampaign::query()->with('links')->find($this->selectedCampaignId) : null;
        $metrics = $campaign ? $this->metrics($campaign) : null;

        return compact('campaigns', 'campaign', 'metrics');
    }

    private function metrics(AnalyticsCampaign $campaign): array
    {
        validator(['from' => $this->from, 'to' => $this->to], ['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']])->validate();
        $sessions = DB::table('analytics_daily_sessions')->whereBetween('date', [$this->from, $this->to])->where('utm_campaign', $campaign->identifier);
        $events = DB::table('analytics_daily_events as event')->join('analytics_daily_sessions as session', function ($join): void {
            $join->on('session.session_id', '=', 'event.session_id')->on('session.date', '=', 'event.date');
        })->whereBetween('event.date', [$this->from, $this->to])->where('session.utm_campaign', $campaign->identifier);
        $visitors = (int) (clone $sessions)->distinct()->count('visitor_id');
        $sessionCount = (int) (clone $sessions)->distinct()->count('session_id');
        $views = (int) (clone $events)->where('event.event_name', 'page_view')->count();
        $count = fn (array $names): int => (int) (clone $events)->whereIn('event.event_name', $names)->distinct()->count('event.event_uuid');
        $orders = (int) (clone $events)->where('event.event_name', 'order_created')->distinct()->count('event.order_id');
        $purchases = (clone $events)->where('event.event_name', 'purchase')->selectRaw('COUNT(DISTINCT event.order_id) AS total, COALESCE(SUM(event.value_cents), 0) AS revenue')->first();
        $linkRows = (clone $sessions)->select('utm_source', 'utm_medium', 'utm_content')->selectRaw('COUNT(DISTINCT session_id) AS sessions, COUNT(DISTINCT visitor_id) AS visitors')
            ->groupBy('utm_source', 'utm_medium', 'utm_content')->orderByDesc('sessions')->get();
        $products = (clone $events)->whereNotNull('event.product_id')->join('products as product', 'product.id', '=', 'event.product_id')->select('event.product_id', 'product.name')->selectRaw("SUM(CASE WHEN event.event_name = 'view_item' THEN 1 ELSE 0 END) AS views, SUM(CASE WHEN event.event_name = 'add_to_cart' THEN 1 ELSE 0 END) AS additions")
            ->groupBy('event.product_id', 'product.name')->orderByDesc('views')->limit(20)->get();
        $series = (clone $sessions)->select('date')->selectRaw('COUNT(DISTINCT session_id) AS sessions, COUNT(DISTINCT visitor_id) AS visitors')->groupBy('date')->orderBy('date')->get();
        $eventSeries = (clone $events)->select('event.date')->selectRaw("COUNT(DISTINCT CASE WHEN event.event_name = 'order_created' THEN event.order_id END) AS orders, COUNT(DISTINCT CASE WHEN event.event_name = 'purchase' THEN event.order_id END) AS purchases, COALESCE(SUM(CASE WHEN event.event_name = 'purchase' THEN event.value_cents ELSE 0 END), 0) AS revenue")
            ->groupBy('event.date')->get()->keyBy('date');
        $series = $series->map(function (object $day) use ($eventSeries): object {
            $eventsForDay = $eventSeries->get($day->date);
            $day->orders = (int) ($eventsForDay->orders ?? 0);
            $day->purchases = (int) ($eventsForDay->purchases ?? 0);

            return $day;
        });

        return [
            'visitors' => $visitors, 'sessions' => $sessionCount, 'views' => $views,
            'additions' => $count(['add_to_cart']), 'checkouts' => $count(['checkout_started', 'begin_checkout']),
            'orders' => $orders, 'purchases' => (int) ($purchases->total ?? 0), 'revenue' => (int) ($purchases->revenue ?? 0),
            'conversion' => $sessionCount > 0 ? ((int) ($purchases->total ?? 0) / $sessionCount) * 100 : 0,
            'links' => $linkRows, 'products' => $products, 'series' => $series,
        ];
    }

    public static function placementOptions(string $channel): array
    {
        return match ($channel) {
            'instagram' => ['stories' => 'Stories', 'feed' => 'Publicação no feed', 'reels' => 'Reels', 'bio' => 'Link na bio'],
            'facebook' => ['publicacao' => 'Publicação', 'stories' => 'Stories', 'grupo' => 'Grupos'],
            'whatsapp' => ['status' => 'Status', 'grupo' => 'Grupos', 'mensagem' => 'Mensagens'],
            'tiktok' => ['video' => 'Vídeo', 'bio' => 'Link na bio'],
            'youtube' => ['descricao-video' => 'Descrição de vídeo', 'shorts' => 'Shorts'],
            'email' => ['newsletter' => 'Newsletter', 'mensagem' => 'Mensagem de divulgação'],
            'telegram' => ['postagem' => 'Postagem'],
            'sites-parceiros' => ['artigo' => 'Artigo', 'banner' => 'Banner'],
            'outro' => ['divulgacao' => 'Divulgação'],
            default => [],
        };
    }
}
