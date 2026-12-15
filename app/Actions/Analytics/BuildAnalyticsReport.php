<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Domain\Analytics\ValueObjects\AnalyticsFilters;
use App\Domain\Analytics\ValueObjects\AnalyticsPeriod;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Support\Analytics\AnalyticsFormat;
use App\Support\Analytics\AnalyticsSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class BuildAnalyticsReport
{
    private ?array $history = null;

    /** @return array<string, mixed> */
    public function overview(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);
        $previous = $this->metrics($period->previous(), $filters);

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Visitantes únicos', AnalyticsFormat::number($metrics['visitors']), $this->variation($metrics['visitors'], $previous['visitors']), 'Pessoas distintas no período.'),
                $this->kpi('Sessões', AnalyticsFormat::number($metrics['sessions']), $this->variation($metrics['sessions'], $previous['sessions']), 'Visitas agrupadas por intervalo de atividade.'),
                $this->kpi('Taxa de rejeição', AnalyticsFormat::percent($metrics['bounce_rate']), $this->variation($metrics['bounce_rate'], $previous['bounce_rate']), 'Sessões sem engajamento e sem compra.', higherIsBetter: false),
                $this->kpi('Receita atribuída', AnalyticsFormat::money($metrics['revenue_cents']), $this->variation($metrics['revenue_cents'], $previous['revenue_cents']), 'Compras aprovadas ligadas a uma sessão consentida.'),
                $this->kpi('Pedidos atribuídos', AnalyticsFormat::number($metrics['orders']), $this->variation($metrics['orders'], $previous['orders']), 'Pedidos com compra aprovada e atribuição analítica.'),
                $this->kpi('Conversão por sessão', AnalyticsFormat::percent($metrics['conversion_rate_session']), $this->variation($metrics['conversion_rate_session'], $previous['conversion_rate_session']), 'Sessões que converteram divididas pelas sessões do recorte.'),
                $this->kpi('Tempo médio por sessão', AnalyticsFormat::duration($metrics['avg_engagement_ms']), $this->variation($metrics['avg_engagement_ms'], $previous['avg_engagement_ms']), 'Tempo ativo declarado pelo navegador.'),
                $this->kpi('Páginas por sessão', AnalyticsFormat::decimal($metrics['pages_per_session'], 2), $this->variation($metrics['pages_per_session'], $previous['pages_per_session']), 'Visualizações de página divididas por sessões.'),
                $this->kpi('Visualizações na sessão', AnalyticsFormat::number($metrics['page_views']), $this->variation($metrics['page_views'], $previous['page_views']), 'Páginas vistas pelas sessões iniciadas no período.'),
                $this->kpi('Engajamento', AnalyticsFormat::percent($metrics['engagement_rate']), $this->variation($metrics['engagement_rate'], $previous['engagement_rate']), 'Sessões engajadas divididas pelas sessões do recorte.'),
            ],
            'series' => $this->series($period, $filters),
            'breakdowns' => [
                $this->sessionBreakdown($period, $filters, 'traffic_source', 'Origem do tráfego', 8, fn (string $value): string => AnalyticsFormat::sourceLabel($value)),
                $this->sessionBreakdown($period, $filters, 'device_type', 'Dispositivos', 6, fn (?string $value): string => $this->deviceLabel($value)),
                $this->eventBreakdown($period, $filters, 'page_path', 'Páginas mais vistas', 'page_view', 8),
            ],
            'funnel' => $this->funnel($period, $filters),
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function realtime(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $now = CarbonImmutable::now('UTC');
        $fiveMinutes = $now->subMinutes(5)->format('Y-m-d H:i:s.v');
        $sessions = DB::table('analytics_sessions')->where('last_activity_at', '>=', $fiveMinutes);
        $events = DB::table('analytics_events')->where('occurred_at', '>=', $fiveMinutes);
        $onlineVisitors = (int) (clone $sessions)->distinct()->count('visitor_id');
        $activeSessions = (int) (clone $sessions)->count();
        $pageViews = (int) (clone $events)->where('event_name', 'page_view')->count();
        $recentEvents = (int) (clone $events)->count();
        $pages = (clone $events)
            ->where('event_name', 'page_view')->select('page_path')
            ->selectRaw('COUNT(*) as total')->groupBy('page_path')->orderByDesc('total')->limit(10)->get();
        $latest = (clone $events)
            ->orderByDesc('occurred_at')->limit(20)->get(['event_name', 'page_path', 'occurred_at']);
        $activity = function (string $column, callable $label) use ($sessions, $activeSessions): array {
            return (clone $sessions)->select($column)->selectRaw('COUNT(*) AS total')->groupBy($column)
                ->orderByDesc('total')->limit(10)->get()->map(fn (object $row): array => [
                    'label' => $label($row->{$column}), 'value' => (int) $row->total, 'formatted' => AnalyticsFormat::number((int) $row->total),
                    'percent' => 100 * $row->total / $activeSessions, 'meta' => 'sessões ativas',
                ])->all();
        };

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Visitantes online', AnalyticsFormat::number($onlineVisitors), null, 'Atividade nos últimos 5 minutos.'),
                $this->kpi('Sessões ativas', AnalyticsFormat::number($activeSessions), null, 'Sessões com atividade nos últimos 5 minutos.'),
                $this->kpi('Páginas vistas', AnalyticsFormat::number($pageViews), null, 'Visualizações nos últimos 5 minutos.'),
                $this->kpi('Eventos recentes', AnalyticsFormat::number($recentEvents), null, 'Eventos dos últimos 5 minutos.'),
            ],
            'breakdowns' => [
                [
                    'title' => 'Páginas ativas',
                    'description' => 'Visualizações nos últimos 5 minutos.',
                    'rows' => $pages->map(fn (object $row): array => [
                        'label' => (string) $row->page_path,
                        'value' => (int) $row->total,
                        'formatted' => AnalyticsFormat::number((int) $row->total),
                        'percent' => $pages->max('total') > 0 ? ((int) $row->total / (int) $pages->max('total')) * 100 : 0,
                        'meta' => 'visualizações',
                    ])->all(),
                    'empty' => 'Nenhuma página ativa nos últimos 5 minutos.',
                ],
                $this->simpleBreakdown('Dispositivos ativos', $activity('device_type', $this->deviceLabel(...))),
                $this->simpleBreakdown('Origens recentes', $activity('traffic_source', AnalyticsFormat::sourceLabel(...))),
            ],
            'table' => [
                'title' => 'Eventos recentes',
                'description' => 'Sem identificação pessoal ou parâmetros de URL.',
                'columns' => ['Evento', 'Página', 'Horário'],
                'rows' => $latest->map(fn (object $row): array => [
                    AnalyticsFormat::eventLabel((string) $row->event_name),
                    (string) $row->page_path,
                    CarbonImmutable::parse((string) $row->occurred_at, 'UTC')->timezone((string) config('app.timezone'))->format('d/m H:i:s'),
                ])->all(),
                'empty' => 'Nenhum evento recente. A coleta pode estar desativada ou sem consentimento.',
            ],
            'note' => 'Tempo real usa os eventos brutos. Os demais relatórios usam a consolidação de até 15 minutos.',
            'poll' => '30s',
        ]);
    }

    /** @return array<string, mixed> */
    public function audience(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);
        $previous = $this->metrics($period->previous(), $filters);
        $frequency = $this->frequencyDistribution($period, $filters);
        $weekday = $this->weekdayDistribution($period, $filters);

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Novos visitantes', AnalyticsFormat::number($metrics['new_visitors']), $this->variation($metrics['new_visitors'], $previous['new_visitors']), 'Primeira visita registrada dentro do período.'),
                $this->kpi('Visitantes recorrentes', AnalyticsFormat::number($metrics['returning_visitors']), $this->variation($metrics['returning_visitors'], $previous['returning_visitors']), 'Já haviam visitado a loja antes do período.'),
                $this->kpi('Sessões por visitante', AnalyticsFormat::decimal($metrics['sessions_per_visitor'], 2), $this->variation($metrics['sessions_per_visitor'], $previous['sessions_per_visitor']), 'Frequência média de retorno.'),
                $this->kpi('Engajamento', AnalyticsFormat::percent($metrics['engagement_rate']), $this->variation($metrics['engagement_rate'], $previous['engagement_rate']), 'Sessões com 10s ou mais, 2+ páginas ou compra.'),
                $this->kpi('Páginas por sessão', AnalyticsFormat::decimal($metrics['pages_per_session'], 2), $this->variation($metrics['pages_per_session'], $previous['pages_per_session']), 'Profundidade média da navegação.'),
                $this->kpi('Tempo médio', AnalyticsFormat::duration($metrics['avg_engagement_ms']), $this->variation($metrics['avg_engagement_ms'], $previous['avg_engagement_ms']), 'Tempo ativo por sessão.'),
            ],
            'series' => $this->series($period, $filters),
            'breakdowns' => [
                $this->sessionBreakdown($period, $filters, 'device_type', 'Dispositivos', 6, fn (?string $value): string => $this->deviceLabel($value)),
                $this->sessionBreakdown($period, $filters, 'browser', 'Navegadores', 8),
                $this->sessionBreakdown($period, $filters, 'operating_system', 'Sistemas operacionais', 8),
                $this->simpleBreakdown('Frequência de sessões', $frequency),
                $this->simpleBreakdown('Sessões por dia da semana', $weekday),
                $this->simpleBreakdown('Horários de início da sessão', $this->sessionHours($period, $filters)),
            ],
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function acquisition(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);
        $previous = $this->metrics($period->previous(), $filters);

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Sessões', AnalyticsFormat::number($metrics['sessions']), $this->variation($metrics['sessions'], $previous['sessions']), 'Todas as origens no período.'),
                $this->kpi('Novos visitantes', AnalyticsFormat::number($metrics['new_visitors']), $this->variation($metrics['new_visitors'], $previous['new_visitors']), 'Primeira visita no período.'),
                $this->kpi('Conversão por sessão', AnalyticsFormat::percent($metrics['conversion_rate_session']), $this->variation($metrics['conversion_rate_session'], $previous['conversion_rate_session']), 'Sessões que converteram divididas pelas sessões do recorte.'),
                $this->kpi('Receita atribuída', AnalyticsFormat::money($metrics['revenue_cents']), $this->variation($metrics['revenue_cents'], $previous['revenue_cents']), 'Receita ligada às sessões consentidas.'),
            ],
            'series' => $this->series($period, $filters),
            'breakdowns' => [
                $this->sessionBreakdown($period, $filters, 'traffic_source', 'Origem do tráfego', 10, fn (string $value): string => AnalyticsFormat::sourceLabel($value)),
                $this->sessionBreakdown($period, $filters, 'utm_source', 'Campanha — origem (utm_source)', 10),
                $this->sessionBreakdown($period, $filters, 'utm_medium', 'Campanha — mídia (utm_medium)', 10),
                $this->sessionBreakdown($period, $filters, 'utm_campaign', 'Campanhas (utm_campaign)', 10),
                $this->sessionBreakdown($period, $filters, 'referrer_domain', 'Domínios de referência', 10),
            ],
            'table' => $this->campaignTable($period, $filters),
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function locations(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);
        $sessionsWithCountry = (int) $this->sessions($period, $filters)->whereNotNull('country_code')->count('session_id');
        $coverage = $metrics['sessions'] > 0 ? ($sessionsWithCountry / $metrics['sessions']) * 100 : 0;
        $unknown = max(0, $metrics['sessions'] - $sessionsWithCountry);

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Sessões localizadas', AnalyticsFormat::number($sessionsWithCountry), null, 'Sessões com país identificado.'),
                $this->kpi('Cobertura geográfica', AnalyticsFormat::percent($coverage), null, 'Sessões localizadas divididas pelo total.'),
                $this->kpi('Sessões sem localização', AnalyticsFormat::number($unknown), null, 'Sem geolocalização confiável.'),
                $this->kpi('Conversão por sessão', AnalyticsFormat::percent($metrics['conversion_rate_session']), null, 'Sessões que converteram divididas pelas sessões do recorte.'),
            ],
            'breakdowns' => [
                $this->sessionBreakdown($period, $filters, 'country_code', 'Países', 10, fn (string $value): string => strtoupper($value)),
                $this->sessionBreakdown($period, $filters, 'region_name', 'Estados e regiões', 10),
                $this->sessionBreakdown($period, $filters, 'city', 'Cidades', 12),
            ],
            'note' => 'A localização é agregada e depende de Cloudflare ou configuração técnica equivalente. IP, latitude e longitude nunca são armazenados. '.$this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function technology(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Sessões', AnalyticsFormat::number($metrics['sessions']), null, 'Sessões no período.'),
                $this->kpi('Engajamento', AnalyticsFormat::percent($metrics['engagement_rate']), null, 'Sessões engajadas.'),
                $this->kpi('Conversão por sessão', AnalyticsFormat::percent($metrics['conversion_rate_session']), null, 'Sessões que converteram divididas pelas sessões do recorte.'),
                $this->kpi('Páginas por sessão', AnalyticsFormat::decimal($metrics['pages_per_session'], 2), null, 'Profundidade média.'),
            ],
            'breakdowns' => [
                $this->sessionBreakdown($period, $filters, 'device_type', 'Dispositivos', 6, fn (?string $value): string => $this->deviceLabel($value)),
                $this->sessionBreakdown($period, $filters, 'browser', 'Navegadores', 10),
                $this->sessionBreakdown($period, $filters, 'operating_system', 'Sistemas operacionais', 10),
            ],
            'table' => $this->technologyTable($period, $filters),
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function navigation(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);
        $topPages = $this->eventBreakdown($period, $filters, 'page_path', 'Páginas mais vistas', 'page_view', 12);
        $landing = $this->sessionBreakdown($period, $filters, 'landing_page', 'Páginas de entrada', 10);
        $exit = $this->sessionBreakdown($period, $filters, 'exit_page', 'Páginas de saída', 10);
        $pages = $this->eventsQuery($period, $filters)->whereIn('event_name', ['page_view', 'page_engagement'])
            ->select('page_path')->selectRaw("SUM(CASE WHEN event_name = 'page_view' THEN 1 ELSE 0 END) AS views, SUM(engagement_ms) AS active_ms")
            ->groupBy('page_path')->orderByDesc('views')->orderBy('page_path')->limit(100)->get();

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Páginas vistas', AnalyticsFormat::number($metrics['page_views']), null, 'Visualizações de página no período.'),
                $this->kpi('Páginas por sessão', AnalyticsFormat::decimal($metrics['pages_per_session'], 2), null, 'Visualizações divididas por sessões.'),
                $this->kpi('Sessões engajadas', AnalyticsFormat::number($metrics['engaged_sessions']), null, '10s+, 2+ páginas ou compra.'),
                $this->kpi('Taxa de rejeição', AnalyticsFormat::percent($metrics['bounce_rate']), null, 'Sessões sem engajamento nem compra.', higherIsBetter: false),
            ],
            'breakdowns' => [$topPages, $landing, $exit, $this->simpleBreakdown('Próximas páginas observadas', $this->pageFlows($period, $filters))],
            'table' => [
                'title' => 'Permanência por página',
                'description' => 'Tempo ativo medido pelo navegador. Não é o tempo total com a página aberta.',
                'columns' => ['Página', 'Visualizações', 'Tempo ativo observado'],
                'rows' => $pages->map(fn (object $row): array => [$row->page_path, AnalyticsFormat::number((int) $row->views), $row->active_ms === null ? '—' : AnalyticsFormat::duration((int) $row->active_ms)])->all(),
                'empty' => 'Nenhuma página observada no período.',
            ],
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function searches(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $base = $this->eventsQuery($period, $filters)->whereIn('event_name', ['search', 'search_no_results']);
        $byTerm = (clone $base)->whereNotNull('search_term')->select('search_term')
            ->selectRaw("COUNT(*) as searches, SUM(CASE WHEN event_name = 'search_no_results' THEN 1 ELSE 0 END) as no_results, COUNT(DISTINCT visitor_id) as visitors, COUNT(DISTINCT session_id) as sessions, AVG(result_count) as avg_results")
            ->groupBy('search_term');
        $rows = (clone $byTerm)->orderByDesc('searches')->orderBy('search_term')->limit(50)->get();
        $noResultTerms = (clone $byTerm)->where('event_name', 'search_no_results')
            ->orderByDesc('no_results')->orderBy('search_term')->limit(10)->get();
        $summary = (clone $base)->selectRaw("COUNT(*) AS searches, SUM(CASE WHEN event_name = 'search_no_results' THEN 1 ELSE 0 END) AS no_results, COUNT(DISTINCT visitor_id) AS visitors, COUNT(DISTINCT session_id) AS sessions, AVG(result_count) AS avg_results, SUM(CASE WHEN search_term IS NULL THEN 1 ELSE 0 END) AS hidden")->first();
        $total = (int) $summary->searches;
        $noResults = (int) $summary->no_results;
        $topTerm = $rows->first()?->search_term;

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Buscas', AnalyticsFormat::number($total), null, 'Buscas registradas no período.'),
                $this->kpi('Buscas sem resultado', AnalyticsFormat::number($noResults), null, 'Termos que não retornaram produtos.', higherIsBetter: false),
                $this->kpi('Taxa sem resultado', AnalyticsFormat::percent($total > 0 ? ($noResults / $total) * 100 : null), null, 'Buscas sem resultado divididas pelo total.', higherIsBetter: false),
                $this->kpi('Visitantes que buscaram', AnalyticsFormat::number((int) $summary->visitors), null, 'Visitantes distintos que fizeram uma busca.'),
                $this->kpi('Buscas com resultado', AnalyticsFormat::number($total - $noResults), null, 'Buscas que retornaram pelo menos um produto.'),
                $this->kpi('Sessões com busca', AnalyticsFormat::number((int) $summary->sessions), null, 'Sessões distintas que tiveram uma busca.'),
                $this->kpi('Média de resultados', $summary->avg_results === null ? '—' : AnalyticsFormat::decimal((float) $summary->avg_results), null, 'Média por busca com quantidade conhecida, incluindo buscas com zero resultados.'),
                $this->kpi('Buscas sem termo exibido', AnalyticsFormat::number((int) $summary->hidden), null, 'Incluídas nos totais, mas sem termo público identificado.'),
            ],
            'table' => [
                'title' => 'Termos pesquisados',
                'description' => 'Ranking de até 50 termos públicos do catálogo. Buscas sem termo exibido continuam nos indicadores acima.',
                'columns' => ['Termo', 'Buscas', 'Sem resultado', 'Visitantes', 'Sessões', 'Taxa sem resultado', 'Média de resultados', 'Com resultado'],
                'rows' => $rows->map(fn (object $row): array => [
                    (string) $row->search_term,
                    AnalyticsFormat::number((int) $row->searches),
                    AnalyticsFormat::number((int) $row->no_results),
                    AnalyticsFormat::number((int) $row->visitors),
                    AnalyticsFormat::number((int) $row->sessions),
                    AnalyticsFormat::percent((int) $row->searches > 0 ? ((int) $row->no_results / (int) $row->searches) * 100 : 0),
                    $row->avg_results === null ? '—' : AnalyticsFormat::decimal((float) $row->avg_results),
                    AnalyticsFormat::number((int) $row->searches - (int) $row->no_results),
                ])->all(),
                'empty' => $total > 0 ? 'Há buscas neste recorte, mas nenhum termo pode ser exibido.' : 'Nenhuma busca consolidada no recorte. Confira o período e a última consolidação.',
            ],
            'breakdowns' => [
                $this->simpleBreakdown('Termos com mais buscas', $rows->take(10)->map(fn (object $row): array => [
                    'label' => (string) $row->search_term,
                    'value' => (int) $row->searches,
                    'formatted' => AnalyticsFormat::number((int) $row->searches),
                    'percent' => $total > 0 ? ((int) $row->searches / $total) * 100 : 0,
                    'meta' => ((int) $row->no_results > 0 ? AnalyticsFormat::number((int) $row->no_results).' sem resultado' : 'com resultados'),
                ])->all()),
                $this->simpleBreakdown('Termos sem resultado', $noResultTerms->map(fn (object $row): array => [
                    'label' => (string) $row->search_term,
                    'value' => (int) $row->no_results,
                    'formatted' => AnalyticsFormat::number((int) $row->no_results),
                    'percent' => $noResults > 0 ? ((int) $row->no_results / $noResults) * 100 : 0,
                    'meta' => 'buscas sem retorno',
                ])->all()),
            ],
            'note' => $topTerm !== null ? 'Termo líder: '.$topTerm.'. '.$this->coverageNote($period) : $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function products(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $views = $this->eventsQuery($period, $filters)->where('event_name', 'view_item')->whereNotNull('product_id')
            ->select('product_id')->selectRaw('COUNT(*) as views, COUNT(DISTINCT session_id) as view_sessions, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('product_id')->get()->keyBy('product_id');
        $cart = $this->eventsQuery($period, $filters)->where('event_name', 'add_to_cart')->whereNotNull('product_id')
            ->select('product_id')->selectRaw('COUNT(*) as adds, COUNT(DISTINCT session_id) as cart_sessions')
            ->groupBy('product_id')->get()->keyBy('product_id');
        $purchases = $this->purchaseEvents($period, $filters, true)
            ->whereNotNull('item.product_id')->select('item.product_id')
            ->selectRaw('COUNT(DISTINCT purchase_event.order_id) as orders, SUM(item.quantity) as quantity, SUM(item.total) as revenue')
            ->groupBy('item.product_id')->get()->keyBy('product_id');
        $ids = collect($views->keys())->merge($cart->keys())->merge($purchases->keys())->map(fn ($id): int => (int) $id)->unique()->values();
        $products = Product::query()->with('category:id,name')->whereIn('id', $ids)->get()->keyBy('id');
        $rows = $ids->map(function (int $id) use ($views, $cart, $purchases, $products): array {
            $view = $views->get($id);
            $cartRow = $cart->get($id);
            $purchase = $purchases->get($id);
            $product = $products->get($id);
            $viewSessions = (int) ($view->view_sessions ?? 0);
            $cartSessions = (int) ($cartRow->cart_sessions ?? 0);
            $orders = (int) ($purchase->orders ?? 0);

            return [
                'product_id' => $id,
                'name' => $product?->name ?? 'Produto #'.$id,
                'category' => $product?->category?->name ?? 'Sem categoria',
                'views' => (int) ($view->views ?? 0),
                'view_sessions' => $viewSessions,
                'visitors' => (int) ($view->visitors ?? 0),
                'adds' => (int) ($cartRow->adds ?? 0),
                'cart_sessions' => $cartSessions,
                'orders' => $orders,
                'quantity' => (int) ($purchase->quantity ?? 0),
                'revenue' => (int) ($purchase->revenue ?? 0),
                'conversion' => $viewSessions > 0 ? ($orders / $viewSessions) * 100 : 0,
                'abandonment' => $cartSessions > 0 ? max(0, 100 - (($orders / $cartSessions) * 100)) : 0,
            ];
        })->sortByDesc('views')->values();
        $totalViews = (int) $rows->sum('views');
        $totalOrders = (int) $rows->sum('orders');
        $totalRevenue = (int) $rows->sum('revenue');

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Visualizações de produto', AnalyticsFormat::number($totalViews), null, 'Eventos view_item no período.'),
                $this->kpi('Adições ao carrinho', AnalyticsFormat::number((int) $rows->sum('adds')), null, 'Eventos add_to_cart.'),
                $this->kpi('Pedidos com produto', AnalyticsFormat::number($totalOrders), null, 'Pedidos aprovados com itens do catálogo.'),
                $this->kpi('Receita de produtos', AnalyticsFormat::money($totalRevenue), null, 'Soma dos itens vendidos, sem frete.'),
                $this->kpi('Conversão média', AnalyticsFormat::percent($rows->sum('view_sessions') > 0 ? ($totalOrders / $rows->sum('view_sessions')) * 100 : 0), null, 'Pedidos divididos por sessões com visualização.'),
            ],
            'table' => [
                'title' => 'Desempenho por produto',
                'description' => 'Visualizações, intenção de compra e pedidos aprovados. A receita usa os itens históricos do pedido.',
                'columns' => ['Produto', 'Categoria', 'Visualizações', 'Adições', 'Pedidos', 'Receita', 'Conversão', 'Abandono do carrinho'],
                'rows' => $rows->take(100)->map(fn (array $row): array => [
                    $row['name'], $row['category'], AnalyticsFormat::number($row['views']), AnalyticsFormat::number($row['adds']),
                    AnalyticsFormat::number($row['orders']), AnalyticsFormat::money($row['revenue']),
                    AnalyticsFormat::percent($row['conversion']), AnalyticsFormat::percent($row['abandonment']),
                ])->all(),
                'empty' => 'Nenhuma visualização ou venda de produto no período.',
            ],
            'breakdowns' => [
                $this->simpleBreakdown('Produtos mais vistos', $rows->take(10)->map(fn (array $row): array => [
                    'label' => $row['name'], 'value' => $row['views'], 'formatted' => AnalyticsFormat::number($row['views']),
                    'percent' => $totalViews > 0 ? ($row['views'] / $totalViews) * 100 : 0, 'meta' => AnalyticsFormat::number($row['orders']).' pedido(s)',
                ])->all()),
                $this->simpleBreakdown('Receita por produto', $rows->sortByDesc('revenue')->take(10)->map(fn (array $row): array => [
                    'label' => $row['name'], 'value' => $row['revenue'], 'formatted' => AnalyticsFormat::money($row['revenue']),
                    'percent' => $totalRevenue > 0 ? ($row['revenue'] / $totalRevenue) * 100 : 0, 'meta' => AnalyticsFormat::percent($row['conversion']).' de conversão',
                ])->all()),
            ],
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function events(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $base = $this->eventsQuery($period, $filters);
        $rows = (clone $base)->select('event_name')
            ->selectRaw('COUNT(*) as total, COUNT(DISTINCT visitor_id) as visitors, COUNT(DISTINCT session_id) as sessions, MAX(occurred_at) as last_at, SUM(COALESCE(value_cents, 0)) as value_cents')
            ->groupBy('event_name')->orderByDesc('total')->get();
        $total = (int) $rows->sum('total');
        $sessions = (int) (clone $base)->distinct()->count('session_id');

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Eventos', AnalyticsFormat::number($total), null, 'Eventos consolidados no período.'),
                $this->kpi('Tipos de evento', AnalyticsFormat::number($rows->count()), null, 'Nomes distintos registrados.'),
                $this->kpi('Sessões com eventos', AnalyticsFormat::number($sessions), null, 'Sessões que produziram ao menos um evento.'),
                $this->kpi('Eventos por sessão', AnalyticsFormat::decimal($sessions > 0 ? $total / $sessions : 0, 2), null, 'Densidade média de eventos.'),
            ],
            'table' => [
                'title' => 'Catálogo de eventos',
                'description' => 'Eventos públicos e comerciais efetivamente registrados. Não são exibidas propriedades brutas.',
                'columns' => ['Evento', 'Total', 'Visitantes', 'Sessões', 'Último evento', 'Valor acumulado'],
                'rows' => $rows->map(fn (object $row): array => [
                    AnalyticsFormat::eventLabel((string) $row->event_name),
                    AnalyticsFormat::number((int) $row->total),
                    AnalyticsFormat::number((int) $row->visitors),
                    AnalyticsFormat::number((int) $row->sessions),
                    $row->last_at ? CarbonImmutable::parse((string) $row->last_at, 'UTC')->timezone((string) config('app.timezone'))->format('d/m/Y H:i') : '—',
                    $row->value_cents !== null ? AnalyticsFormat::money((int) $row->value_cents) : '—',
                ])->all(),
                'empty' => 'Nenhum evento no período.',
            ],
            'breakdowns' => [
                $this->simpleBreakdown('Eventos mais frequentes', $rows->take(12)->map(fn (object $row): array => [
                    'label' => AnalyticsFormat::eventLabel((string) $row->event_name), 'value' => (int) $row->total,
                    'formatted' => AnalyticsFormat::number((int) $row->total), 'percent' => $total > 0 ? ((int) $row->total / $total) * 100 : 0,
                    'meta' => AnalyticsFormat::number((int) $row->sessions).' sessão(ões)',
                ])->all()),
            ],
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function conversion(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $metrics = $this->metrics($period, $filters);
        $previous = $this->metrics($period->previous(), $filters);
        $funnel = $this->funnel($period, $filters);

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Conversão por visitante', AnalyticsFormat::percent($metrics['conversion_rate_visitor']), $this->variation($metrics['conversion_rate_visitor'], $previous['conversion_rate_visitor']), 'Visitantes que converteram divididos pelos visitantes do recorte.'),
                $this->kpi('Conversão por sessão', AnalyticsFormat::percent($metrics['conversion_rate_session']), $this->variation($metrics['conversion_rate_session'], $previous['conversion_rate_session']), 'Sessões que converteram divididas pelas sessões do recorte.'),
                $this->kpi('Pedidos atribuídos', AnalyticsFormat::number($metrics['orders']), $this->variation($metrics['orders'], $previous['orders']), 'Pedidos com pagamento aprovado.'),
                $this->kpi('Receita atribuída', AnalyticsFormat::money($metrics['revenue_cents']), $this->variation($metrics['revenue_cents'], $previous['revenue_cents']), 'Receita das compras atribuídas.'),
                $this->kpi('Ticket médio', AnalyticsFormat::money($metrics['avg_order_value_cents']), $this->variation($metrics['avg_order_value_cents'], $previous['avg_order_value_cents']), 'Receita dividida por pedidos.'),
                $this->kpi('Abandono estimado do checkout', AnalyticsFormat::percent($funnel['checkout_abandonment']), null, 'Sessões maduras sem pedido posterior observado.', higherIsBetter: false),
                $this->kpi('Abandono estimado do carrinho', AnalyticsFormat::percent($funnel['cart_abandonment']), null, 'Sessões maduras com adição ao carrinho e sem pedido posterior observado.', higherIsBetter: false),
            ],
            'funnel' => $funnel,
            'breakdowns' => [
                $this->sessionBreakdown($period, $filters, 'traffic_source', 'Conversão por origem', 10, fn (string $value): string => AnalyticsFormat::sourceLabel($value)),
                $this->sessionBreakdown($period, $filters, 'device_type', 'Conversão por dispositivo', 6, fn (?string $value): string => $this->deviceLabel($value)),
            ],
            'table' => $this->campaignTable($period, $filters),
            'note' => $this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function retention(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $population = $this->sessions($period, $filters)->select('visitor_id');
        $first = DB::table('analytics_daily_sessions')->whereIn('visitor_id', $population)
            ->select('visitor_id')->selectRaw('MIN(date) as first_date')->groupBy('visitor_id');
        $cohort = DB::query()->fromSub($first, 'first_visit');
        $returning = (clone $cohort)->where('first_date', '<', $period->startDate())->count();
        $cohort->whereBetween('first_date', [$period->startDate(), $period->endDate()]);
        $horizons = [1, 7, 14, 30];
        $cutoff = CarbonImmutable::today((string) config('app.timezone'));
        $cohort->select('first_date')->selectRaw('COUNT(*) as visitors')->groupBy('first_date');
        foreach ($horizons as $day) {
            $target = DB::getDriverName() === 'sqlite' ? "date(first_date, '+{$day} days')" : "DATE_ADD(first_date, INTERVAL {$day} DAY)";
            $cohort->selectRaw("SUM(CASE WHEN {$target} < ? AND EXISTS (SELECT 1 FROM analytics_daily_sessions AS activity WHERE activity.visitor_id = first_visit.visitor_id AND activity.date = {$target}) THEN 1 ELSE 0 END) AS d{$day}", [$cutoff->toDateString()]);
        }
        $weeks = [];
        $mature = $retained = array_fill_keys($horizons, 0);
        $cohortTotal = 0;
        foreach ($cohort->get() as $row) {
            $firstDate = CarbonImmutable::parse($row->first_date, $cutoff->timezone);
            $week = $firstDate->startOfWeek()->toDateString();
            $weeks[$week] ??= ['label' => $firstDate->startOfWeek()->format('d/m/Y'), 'visitors' => 0, 'mature' => array_fill_keys($horizons, 0), 'retained' => array_fill_keys($horizons, 0)];
            $weeks[$week]['visitors'] += (int) $row->visitors;
            $cohortTotal += (int) $row->visitors;
            foreach ($horizons as $day) {
                if ($firstDate->addDays($day)->lt($cutoff)) {
                    $mature[$day] += (int) $row->visitors;
                    $retained[$day] += (int) $row->{'d'.$day};
                    $weeks[$week]['mature'][$day] += (int) $row->visitors;
                    $weeks[$week]['retained'][$day] += (int) $row->{'d'.$day};
                }
            }
        }
        $rate = static fn (int $numerator, int $denominator): ?float => $denominator > 0 ? 100 * $numerator / $denominator : null;
        $customers = $this->purchaseEvents($period, $filters)->whereNotNull('sale.customer_id')->select('sale.customer_id')
            ->selectRaw('COUNT(DISTINCT purchase_event.order_id) as orders')->groupBy('sale.customer_id');
        $buyers = DB::query()->fromSub($customers, 'buyers');

        return $this->base($period, [
            'kpis' => [
                $this->kpi('Visitantes recorrentes', AnalyticsFormat::percent($rate($returning, $cohortTotal + $returning)), null, 'Já visitavam a loja no histórico disponível.'),
                $this->kpi('Retenção D7', AnalyticsFormat::percent($rate($retained[7], $mature[7])), null, 'Retorno exatamente no sétimo dia completo.'),
                $this->kpi('Retenção D30', AnalyticsFormat::percent($rate($retained[30], $mature[30])), null, 'Retorno exatamente no trigésimo dia completo.'),
                $this->kpi('Recompra', AnalyticsFormat::percent($rate((clone $buyers)->where('orders', '>=', 2)->count(), $buyers->count())), null, 'Clientes cadastrados com 2+ pedidos atribuídos no período. Não inclui convidados.'),
                $this->kpi('Novos visitantes', AnalyticsFormat::number($cohortTotal), null, 'Primeira visita no histórico disponível.'),
                $this->kpi('Retenção D1', AnalyticsFormat::percent($rate($retained[1], $mature[1])), null, 'Retorno exatamente no primeiro dia completo.'),
            ],
            'table' => [
                'title' => 'Retenção por coorte',
                'description' => 'Semanas pela primeira visita observada. Cada Dn mede retorno naquele dia, não retorno acumulado.',
                'columns' => ['Coorte', 'Novos visitantes', 'D1', 'D7', 'D14', 'D30'],
                'rows' => collect($weeks)->sortKeysDesc()->values()->map(fn (array $row): array => [
                    $row['label'], AnalyticsFormat::number($row['visitors']),
                    ...array_map(fn (int $day): string => AnalyticsFormat::percent($row['mature'][$day] === $row['visitors'] ? $rate($row['retained'][$day], $row['visitors']) : null), $horizons),
                ])->all(),
                'empty' => 'Ainda não há coortes suficientes no período.',
            ],
            'note' => 'Os filtros selecionam visitantes; retornos consideram qualquer sessão posterior. As taxas gerais só usam visitantes com janela completa. '.$this->coverageNote($period),
        ]);
    }

    /** @return array<string, mixed> */
    public function filterOptions(): array
    {
        $sessions = DB::table('analytics_daily_sessions');
        $events = DB::table('analytics_daily_events');

        return [
            'sources' => (clone $sessions)->whereNotNull('traffic_source')->distinct()->orderBy('traffic_source')->limit(50)->pluck('traffic_source')
                ->mapWithKeys(fn ($value): array => [(string) $value => AnalyticsFormat::sourceLabel((string) $value)])->all(),
            'media' => (clone $sessions)->whereNotNull('utm_medium')->distinct()->orderBy('utm_medium')->limit(100)->pluck('utm_medium', 'utm_medium')->all(),
            'campaigns' => (clone $sessions)->whereNotNull('utm_campaign')->distinct()->orderBy('utm_campaign')->limit(100)->pluck('utm_campaign', 'utm_campaign')->all(),
            'countries' => (clone $sessions)->whereNotNull('country_code')->distinct()->orderBy('country_code')->limit(100)->pluck('country_code', 'country_code')->all(),
            'regions' => (clone $sessions)->whereNotNull('region_code')->distinct()->orderBy('region_name')->limit(100)->pluck('region_name', 'region_code')->all(),
            'cities' => (clone $sessions)->whereNotNull('city')->distinct()->orderBy('city')->limit(100)->pluck('city', 'city')->all(),
            'devices' => (clone $sessions)->whereNotNull('device_type')->distinct()->orderBy('device_type')->pluck('device_type')
                ->mapWithKeys(fn ($value): array => [(string) $value => $this->deviceLabel((string) $value)])->all(),
            'browsers' => (clone $sessions)->whereNotNull('browser')->distinct()->orderBy('browser')->limit(100)->pluck('browser', 'browser')->all(),
            'products' => Product::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all(),
            'categories' => Category::query()->orderBy('name')->limit(200)->pluck('name', 'id')->all(),
            'events' => (clone $events)->distinct()->orderBy('event_name')->limit(100)->pluck('event_name')
                ->mapWithKeys(fn ($value): array => [(string) $value => AnalyticsFormat::eventLabel((string) $value)])->all(),
        ];
    }

    public function comparison(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $coverage = $this->coverage($period);
        $rows = [];
        foreach ([$period, $period->previous()] as $range) {
            $available = $coverage['first_date'] !== null && $range->startDate() >= $coverage['first_date'];
            $population = $this->sessions($range, $filters);
            $rows[] = [
                'label' => $range->label,
                'sessions' => $available ? AnalyticsFormat::number($population->count()) : '—',
                'visitors' => $available ? AnalyticsFormat::number($population->distinct()->count('visitor_id')) : '—',
                'events' => $available ? AnalyticsFormat::number($this->eventsQuery($range, $filters)->count()) : '—',
            ];
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function base(AnalyticsPeriod $period, array $data): array
    {
        $coverage = $this->coverage($period);
        if (! isset($data['poll']) && ($coverage['first_date'] === null || $period->endDate() < $coverage['first_date'])) {
            foreach ($data['kpis'] as &$kpi) {
                $kpi['value'] = '—';
                $kpi['trend'] = null;
            }
            unset($kpi);
            unset($data['series'], $data['funnel']);
        }

        return array_merge([
            'period' => $period->toArray(),
            'coverage' => $coverage,
        ], $data);
    }

    /** @return array<string, mixed> */
    private function metrics(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $sessions = $this->sessions($period, $filters);
        $visitors = (int) (clone $sessions)->distinct()->count('visitor_id');
        $sessionCount = (int) (clone $sessions)->count('session_id');
        $pageViews = (int) (clone $sessions)->sum('page_views_count');
        $engagement = (int) (clone $sessions)->sum('engagement_ms');
        $purchaseSessions = $this->purchaseEvents($period, $filters)
            ->whereIn('purchase_event.session_id', (clone $sessions)->select('session_id'));
        $convertedSessions = (clone $purchaseSessions)->distinct()->count('purchase_event.session_id');
        $convertedVisitors = (clone $purchaseSessions)->distinct()->count('purchase_event.visitor_id');
        $purchaseSessions->select('purchase_event.session_id');
        $engaged = (int) (clone $sessions)->where(function (Builder $query) use ($purchaseSessions): void {
            $query->where('is_engaged', true)->orWhereIn('session_id', $purchaseSessions);
        })->count('session_id');
        $bounce = max(0, $sessionCount - $engaged);
        $firstSeen = DB::table('analytics_daily_sessions')->select('visitor_id')->selectRaw('MIN(date) as first_date')->groupBy('visitor_id');
        $newVisitors = (int) (clone $sessions)->joinSub($firstSeen, 'first_seen', fn ($join) => $join->on('first_seen.visitor_id', '=', 'analytics_daily_sessions.visitor_id'))
            ->where('first_seen.first_date', '>=', $period->startDate())->distinct()->count('analytics_daily_sessions.visitor_id');
        $newVisitors = min($visitors, $newVisitors);
        $purchases = $this->purchaseStats($period, $filters);
        $orders = $purchases['orders'];
        $revenue = $purchases['revenue_cents'];

        return [
            'visitors' => $visitors,
            'new_visitors' => $newVisitors,
            'returning_visitors' => max(0, $visitors - $newVisitors),
            'sessions' => $sessionCount,
            'page_views' => $pageViews,
            'engagement_ms' => $engagement,
            'avg_engagement_ms' => $sessionCount > 0 ? $engagement / $sessionCount : 0,
            'engaged_sessions' => $engaged,
            'bounce_sessions' => $bounce,
            'bounce_rate' => $sessionCount > 0 ? ($bounce / $sessionCount) * 100 : 0,
            'engagement_rate' => $sessionCount > 0 ? ($engaged / $sessionCount) * 100 : 0,
            'pages_per_session' => $sessionCount > 0 ? $pageViews / $sessionCount : 0,
            'sessions_per_visitor' => $visitors > 0 ? $sessionCount / $visitors : 0,
            'orders' => $orders,
            'revenue_cents' => $revenue,
            'avg_order_value_cents' => $orders > 0 ? intdiv($revenue, $orders) : 0,
            'conversion_rate_visitor' => $visitors > 0 ? ($convertedVisitors / $visitors) * 100 : null,
            'conversion_rate_session' => $sessionCount > 0 ? ($convertedSessions / $sessionCount) * 100 : null,
        ];
    }

    /** @return array{orders: int, revenue_cents: int} */
    private function purchaseStats(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $withItems = $filters->productId !== null || $filters->categoryId !== null;
        $query = $this->purchaseEvents($period, $filters, $withItems);
        $orders = (int) (clone $query)->distinct()->count('purchase_event.order_id');
        $revenue = (int) (clone $query)->sum($withItems ? 'item.total' : 'sale.total_cents');

        return ['orders' => $orders, 'revenue_cents' => $revenue];
    }

    private function purchaseEvents(AnalyticsPeriod $period, AnalyticsFilters $filters, bool $withItems = false): Builder
    {
        $query = DB::table('analytics_daily_events as purchase_event')
            ->join('orders as sale', 'sale.id', '=', 'purchase_event.order_id')
            ->whereBetween('purchase_event.date', [$period->startDate(), $period->endDate()])
            ->where('purchase_event.event_name', 'purchase')
            ->where('purchase_event.id', '=', DB::table('analytics_daily_events as earlier')
                ->select('earlier.id')->where('earlier.event_name', 'purchase')
                ->whereColumn('earlier.order_id', 'sale.id')->orderBy('earlier.occurred_at')->orderBy('earlier.id')->limit(1))
            ->whereExists(DB::table('payments as paid')->selectRaw('1')
                ->whereColumn('paid.order_id', 'sale.id')->whereColumn('paid.amount_cents', 'sale.total_cents')
                ->whereIn('paid.status', [PaymentStatus::APPROVED->value, PaymentStatus::REFUNDED->value])
                ->whereIn('paid.gateway', ['asaas', 'mercado_pago'])->where('paid.is_demo', false)->where('paid.environment', 'production'));
        // The payment may be confirmed after the original session's reporting period.
        $origin = DB::table('analytics_daily_sessions as origin')->selectRaw('1')
            ->whereColumn('origin.session_id', 'purchase_event.session_id')
            ->where('origin.id', '=', $this->originalSessionId('purchase_event.session_id'));
        $this->applySessionFiltersToAlias($origin, $filters, 'origin');
        if ($filters->hasDimensionFilters()) {
            $query->whereExists($origin);
        }
        if ($filters->eventName !== null && $filters->eventName !== 'purchase') {
            $query->whereRaw('1 = 0');
        }
        if ($withItems || $filters->productId !== null || $filters->categoryId !== null) {
            $query->join('order_items as item', 'item.order_id', '=', 'purchase_event.order_id')->whereNotNull('item.product_id');
            if ($filters->productId !== null) {
                $query->where('item.product_id', $filters->productId);
            }
            if ($filters->categoryId !== null) {
                $query->join('products as purchase_product', 'purchase_product.id', '=', 'item.product_id')
                    ->where('purchase_product.category_id', $filters->categoryId);
            }
        }

        return $query;
    }

    private function sessions(AnalyticsPeriod $period, AnalyticsFilters $filters): Builder
    {
        $query = $this->sessionBase($period, $filters);
        if ($filters->hasEventFilters()) {
            $query->where(function (Builder $matching) use ($period, $filters): void {
                if ($filters->eventName !== 'purchase') {
                    $matching->whereIn('analytics_daily_sessions.session_id', $this->eventBase($period, $filters)->select('session_id'));
                }
                if ($filters->eventName === null || $filters->eventName === 'purchase') {
                    $matching->orWhereIn('analytics_daily_sessions.session_id', $this->purchaseEvents($period, $filters)->select('purchase_event.session_id'));
                }
            });
        }

        return $query;
    }

    private function sessionBase(AnalyticsPeriod $period, AnalyticsFilters $filters): Builder
    {
        $query = DB::table('analytics_daily_sessions')->whereBetween('date', [$period->startDate(), $period->endDate()])
            ->where('analytics_daily_sessions.id', '=', $this->originalSessionId('analytics_daily_sessions.session_id'));
        $this->applySessionFiltersToAlias($query, $filters, 'analytics_daily_sessions');

        return $query;
    }

    private function originalSessionId(string $sessionColumn): Builder
    {
        return DB::table('analytics_daily_sessions as first_fact')->selectRaw('MIN(first_fact.id)')
            ->whereColumn('first_fact.session_id', $sessionColumn);
    }

    private function eventBase(AnalyticsPeriod $period, AnalyticsFilters $filters): Builder
    {
        $query = DB::table('analytics_daily_events')->whereBetween('date', [$period->startDate(), $period->endDate()]);
        if ($filters->productId !== null) {
            $query->where('product_id', $filters->productId);
        }
        if ($filters->categoryId !== null) {
            $query->where('category_id', $filters->categoryId);
        }
        if ($filters->eventName !== null) {
            $query->where('event_name', $filters->eventName);
        }
        if ($filters->source !== null || $filters->medium !== null || $filters->campaign !== null
            || $filters->country !== null || $filters->region !== null || $filters->city !== null
            || $filters->device !== null || $filters->browser !== null) {
            $query->whereIn('session_id', $this->sessionBase($period, $filters)->select('session_id'));
        }

        return $query;
    }

    private function eventsQuery(AnalyticsPeriod $period, AnalyticsFilters $filters): Builder
    {
        return $this->eventBase($period, $filters);
    }

    private function applySessionFiltersToAlias(Builder $query, AnalyticsFilters $filters, string $alias): void
    {
        $query
            ->when($filters->source !== null, fn (Builder $q) => $q->where($alias.'.traffic_source', $filters->source))
            ->when($filters->medium !== null, fn (Builder $q) => $q->where($alias.'.utm_medium', $filters->medium))
            ->when($filters->campaign !== null, fn (Builder $q) => $q->where($alias.'.utm_campaign', $filters->campaign))
            ->when($filters->country !== null, fn (Builder $q) => $q->where($alias.'.country_code', $filters->country))
            ->when($filters->region !== null, fn (Builder $q) => $q->where($alias.'.region_code', $filters->region))
            ->when($filters->city !== null, fn (Builder $q) => $q->where($alias.'.city', $filters->city))
            ->when($filters->device !== null, fn (Builder $q) => $q->where($alias.'.device_type', $filters->device))
            ->when($filters->browser !== null, fn (Builder $q) => $q->where($alias.'.browser', $filters->browser));
    }

    /** @return array<string, mixed> */
    private function series(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $long = $period->isLong();
        $sessionDate = $long ? 'substr(analytics_daily_sessions.date, 1, 7)' : 'analytics_daily_sessions.date';
        $sessionRows = $this->sessions($period, $filters)
            ->selectRaw("{$sessionDate} as bucket, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as sessions")
            ->groupBy('bucket')->get()->keyBy('bucket');
        $purchaseDate = $long ? 'substr(purchase_event.date, 1, 7)' : 'purchase_event.date';
        $purchaseRows = $this->purchaseEvents($period, $filters)->selectRaw("{$purchaseDate} as bucket, COUNT(DISTINCT purchase_event.order_id) as orders")
            ->groupBy('bucket')->get()->keyBy('bucket');
        $buckets = [];
        if ($long) {
            $cursor = $period->start->startOfMonth();
            $end = $period->end->startOfMonth();
            while ($cursor->lte($end)) {
                $buckets[] = $cursor->format('Y-m');
                $cursor = $cursor->addMonth();
            }
        } else {
            $buckets = $period->dates();
        }
        $labels = [];
        foreach ($buckets as $bucket) {
            $labels[] = $long
                ? ucfirst(CarbonImmutable::createFromFormat('!Y-m', $bucket, (string) config('app.timezone'))->locale('pt_BR')->translatedFormat('M/y'))
                : CarbonImmutable::createFromFormat('!Y-m-d', $bucket, (string) config('app.timezone'))->format('d/m');
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Visitantes', 'color' => '#dc2626', 'data' => array_map(fn (string $bucket): int => (int) ($sessionRows->get($bucket)->visitors ?? 0), $buckets)],
                ['label' => 'Sessões', 'color' => '#71717a', 'data' => array_map(fn (string $bucket): int => (int) ($sessionRows->get($bucket)->sessions ?? 0), $buckets)],
                ['label' => 'Pedidos', 'color' => '#059669', 'data' => array_map(fn (string $bucket): int => (int) ($purchaseRows->get($bucket)->orders ?? 0), $buckets)],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function sessionBreakdown(AnalyticsPeriod $period, AnalyticsFilters $filters, string $column, string $title, int $limit = 10, ?callable $label = null): array
    {
        $query = $this->sessions($period, $filters)->whereNotNull($column)
            ->select($column)->selectRaw('COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as sessions, SUM(page_views_count) as page_views, SUM(engagement_ms) as engagement_ms')
            ->groupBy($column)->orderByDesc('sessions')->orderByRaw('MIN(analytics_daily_sessions.id)')->limit($limit);
        $rows = $query->get();
        $total = (int) $this->sessions($period, $filters)->count('session_id');
        $withItems = $filters->productId !== null || $filters->categoryId !== null;
        $purchases = $rows->isEmpty() ? collect() : $this->purchaseEvents($period, $filters, $withItems)
            ->join('analytics_daily_sessions as s', 's.session_id', '=', 'purchase_event.session_id')
            ->where('s.id', '=', $this->originalSessionId('purchase_event.session_id'))
            ->whereBetween('s.date', [$period->startDate(), $period->endDate()])
            ->whereIn('s.'.$column, $rows->pluck($column))
            ->select('s.'.$column.' as bucket')
            ->selectRaw('COUNT(DISTINCT purchase_event.order_id) as orders, COUNT(DISTINCT purchase_event.session_id) as converted, SUM('.($withItems ? 'item.total' : 'sale.total_cents').') as revenue')
            ->groupBy('s.'.$column)->get()->keyBy('bucket');

        return [
            'title' => $title,
            'rows' => $rows->map(function (object $row) use ($column, $total, $purchases, $label): array {
                $value = (string) $row->{$column};
                $purchase = $purchases->get($value);
                $sessions = (int) $row->sessions;
                $orders = (int) ($purchase->orders ?? 0);
                $revenue = (int) ($purchase->revenue ?? 0);
                $conversion = ((int) ($purchase->converted ?? 0) / $sessions) * 100;

                return [
                    'label' => $label ? $label($value) : $value,
                    'value' => $sessions,
                    'formatted' => AnalyticsFormat::number($sessions),
                    'percent' => $total > 0 ? ($sessions / $total) * 100 : 0,
                    'meta' => AnalyticsFormat::number((int) $row->visitors).' visitante(s) · '.AnalyticsFormat::percent($conversion).' de conversão · '.AnalyticsFormat::money($revenue),
                    'conversion' => $conversion,
                    'orders' => $orders,
                    'revenue_cents' => $revenue,
                    'visitors' => (int) $row->visitors,
                ];
            })->all(),
            'empty' => 'Sem dados para este recorte.',
        ];
    }

    /** @return array<string, mixed> */
    private function eventBreakdown(AnalyticsPeriod $period, AnalyticsFilters $filters, string $column, string $title, ?string $eventName = null, int $limit = 10): array
    {
        $query = $this->eventsQuery($period, $filters)->whereNotNull($column);
        if ($eventName !== null) {
            $query->where('event_name', $eventName);
        }
        $rows = $query->select($column)->selectRaw('COUNT(*) as total, COUNT(DISTINCT visitor_id) as visitors, COUNT(DISTINCT session_id) as sessions')
            ->groupBy($column)->orderByDesc('total')->limit($limit)->get();
        $total = (int) (clone $this->eventsQuery($period, $filters))->when($eventName !== null, fn (Builder $q) => $q->where('event_name', $eventName))->count();

        return [
            'title' => $title,
            'rows' => $rows->map(fn (object $row): array => [
                'label' => (string) $row->{$column},
                'value' => (int) $row->total,
                'formatted' => AnalyticsFormat::number((int) $row->total),
                'percent' => $total > 0 ? ((int) $row->total / $total) * 100 : 0,
                'meta' => AnalyticsFormat::number((int) $row->sessions).' sessão(ões) · '.AnalyticsFormat::number((int) $row->visitors).' visitante(s)',
            ])->all(),
            'empty' => 'Sem dados para este recorte.',
        ];
    }

    /** @param list<array{label: string, value: int, formatted: string, percent: float, meta: string}> $rows */
    private function simpleBreakdown(string $title, array $rows): array
    {
        return ['title' => $title, 'rows' => $rows, 'empty' => 'Sem dados para este recorte.'];
    }

    /** @return array<string, mixed> */
    private function campaignTable(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $rows = $this->sessionBreakdown($period, $filters, 'utm_campaign', 'Campanhas', 50)['rows'];

        return [
            'title' => 'Desempenho de campanhas',
            'description' => 'Campanhas identificadas por utm_campaign. Sessões sem campanha não entram nesta tabela.',
            'columns' => ['Campanha', 'Sessões', 'Pedidos', 'Conversão', 'Receita'],
            'rows' => collect($rows)->map(fn (array $row): array => [
                $row['label'], $row['formatted'], AnalyticsFormat::number($row['orders'] ?? 0),
                AnalyticsFormat::percent($row['conversion']),
                AnalyticsFormat::money($row['revenue_cents'] ?? 0),
            ])->all(),
            'empty' => 'Nenhuma campanha identificada no período.',
        ];
    }

    /** @return array<string, mixed> */
    private function technologyTable(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $rows = $this->sessions($period, $filters)->select('device_type', 'browser', 'operating_system')
            ->selectRaw('COUNT(*) as sessions, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('device_type', 'browser', 'operating_system')->orderByDesc('sessions')->limit(50)->get();

        return [
            'title' => 'Combinações de tecnologia',
            'description' => 'Dispositivo, navegador e sistema operacional mais frequentes.',
            'columns' => ['Dispositivo', 'Navegador', 'Sistema', 'Sessões', 'Visitantes'],
            'rows' => $rows->map(fn (object $row): array => [
                $this->deviceLabel($row->device_type), $row->browser ?? 'Não identificado', $row->operating_system ?? 'Não identificado',
                AnalyticsFormat::number((int) $row->sessions), AnalyticsFormat::number((int) $row->visitors),
            ])->all(),
            'empty' => 'Nenhum dado de tecnologia no período.',
        ];
    }

    /** @return array<string, mixed> */
    private function funnel(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $population = $this->sessions($period, $filters);
        $sessions = (clone $population)->count();
        $stepsReached = array_fill(0, 6, 0);
        $stepsReached[0] = $sessions;
        $events = DB::table('analytics_daily_events')->whereBetween('date', [$period->startDate(), $period->endDate()])
            ->whereIn('session_id', (clone $population)->select('session_id'))
            ->where(function (Builder $query) use ($filters, $period): void {
                $query->where(function (Builder $interaction) use ($filters): void {
                    $interaction->whereIn('event_name', ['view_item', 'add_to_cart'])
                        ->when($filters->productId !== null, fn (Builder $q) => $q->where('product_id', $filters->productId))
                        ->when($filters->categoryId !== null, fn (Builder $q) => $q->where('category_id', $filters->categoryId));
                })->orWhereIn('event_name', ['checkout_started', 'begin_checkout', 'order_created'])
                    ->orWhereIn('event_uuid', $this->purchaseEvents($period, $filters)->select('purchase_event.event_uuid'));
            })->orderBy('session_id')->orderBy('occurred_at')->orderBy('id');
        $sessionId = null;
        $stage = 0;
        $at = '';
        $orders = [];
        foreach ($events->lazy(1000) as $event) {
            if ($sessionId !== $event->session_id) {
                $sessionId = $event->session_id;
                $stage = 0;
                $at = '';
                $orders = [];
            }
            $step = match ($event->event_name) {
                'view_item' => 1,
                'add_to_cart' => 2,
                'checkout_started', 'begin_checkout' => 3,
                'order_created' => 4,
                'purchase' => 5,
            };
            if ($step === 4 && $stage >= 3 && $event->occurred_at > $at && $event->order_id !== null) {
                $orders[$event->order_id] = $event->occurred_at;
            }
            if ($step === $stage + 1 && $event->occurred_at > $at
                && ($step !== 5 || (isset($orders[$event->order_id]) && $orders[$event->order_id] < $event->occurred_at))) {
                $stepsReached[$step]++;
                $stage = $step;
                $at = $event->occurred_at;
            }
        }
        $steps = [
            ['label' => 'Sessões', 'value' => $sessions],
            ['label' => 'Visualizaram produto', 'value' => $stepsReached[1]],
            ['label' => 'Adicionaram ao carrinho', 'value' => $stepsReached[2]],
            ['label' => 'Iniciaram checkout', 'value' => $stepsReached[3]],
            ['label' => 'Criaram pedido', 'value' => $stepsReached[4]],
            ['label' => 'Compraram', 'value' => $stepsReached[5]],
        ];
        $first = max(1, $sessions);
        $previous = null;
        $result = [];
        foreach ($steps as $step) {
            $result[] = [
                'label' => $step['label'],
                'value' => $step['value'],
                'formatted' => AnalyticsFormat::number($step['value']),
                'from_first' => ($step['value'] / $first) * 100,
                'from_previous' => $previous !== null && $previous > 0 ? ($step['value'] / $previous) * 100 : ($previous === 0 ? 0 : 100),
            ];
            $previous = $step['value'];
        }

        return [
            'steps' => $result,
            'checkout_abandonment' => $this->abandonment($period, $filters, $population, ['checkout_started', 'begin_checkout']),
            'cart_abandonment' => $this->abandonment($period, $filters, $population, ['add_to_cart']),
        ];
    }

    private function abandonment(AnalyticsPeriod $period, AnalyticsFilters $filters, Builder $population, array $names): ?float
    {
        $eligible = DB::table('analytics_daily_events as activity')
            ->whereBetween('activity.date', [$period->startDate(), $period->endDate()])
            ->whereIn('activity.session_id', (clone $population)->select('session_id'))
            ->whereIn('activity.event_name', $names)
            ->when($names === ['add_to_cart'] && $filters->productId !== null, fn (Builder $q) => $q->where('activity.product_id', $filters->productId))
            ->when($names === ['add_to_cart'] && $filters->categoryId !== null, fn (Builder $q) => $q->where('activity.category_id', $filters->categoryId))
            ->select('activity.session_id', 'activity.visitor_id')->selectRaw('MAX(activity.occurred_at) as last_at')
            ->groupBy('activity.session_id', 'activity.visitor_id');
        $mature = DB::query()->fromSub($eligible, 'attempt')
            ->where('attempt.last_at', '<=', CarbonImmutable::now('UTC')->subHours(AnalyticsSettings::abandonmentHours())->format('Y-m-d H:i:s.v'));
        $total = (clone $mature)->count();
        if ($total === 0) {
            return null;
        }
        $withoutOrder = $mature->whereNotExists(DB::table('analytics_daily_events as created')->selectRaw('1')
            ->whereColumn('created.visitor_id', 'attempt.visitor_id')->where('created.event_name', 'order_created')
            ->whereColumn('created.occurred_at', '>=', 'attempt.last_at'))->count();

        return $withoutOrder / $total * 100;
    }

    private function pageFlows(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $ordered = $this->eventsQuery($period, $filters)->where('event_name', 'page_view')->select('page_path')
            ->selectRaw('LAG(page_path) OVER (PARTITION BY session_id ORDER BY occurred_at, id) AS previous_path');
        $rows = DB::query()->fromSub($ordered, 'journey')->whereNotNull('previous_path')
            ->select('previous_path', 'page_path')->selectRaw('COUNT(*) AS total')->groupBy('previous_path', 'page_path')
            ->orderByDesc('total')->orderBy('previous_path')->orderBy('page_path')->limit(12)->get();
        $max = $rows->max('total');

        return $rows->map(fn (object $row): array => [
            'label' => $row->previous_path.' → '.$row->page_path, 'value' => (int) $row->total,
            'formatted' => AnalyticsFormat::number((int) $row->total), 'percent' => 100 * $row->total / $max, 'meta' => 'transições',
        ])->all();
    }

    /** @return list<array{label: string, value: int, formatted: string, percent: float, meta: string}> */
    private function frequencyDistribution(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $counts = $this->sessions($period, $filters)->select('visitor_id')->selectRaw('COUNT(*) as sessions')
            ->groupBy('visitor_id')->pluck('sessions');
        $buckets = ['1' => 0, '2' => 0, '3 a 4' => 0, '5 a 9' => 0, '10+' => 0];
        foreach ($counts as $count) {
            $count = (int) $count;
            $key = match (true) {
                $count <= 1 => '1',
                $count === 2 => '2',
                $count <= 4 => '3 a 4',
                $count <= 9 => '5 a 9',
                default => '10+',
            };
            $buckets[$key]++;
        }
        $total = max(1, array_sum($buckets));

        return collect($buckets)->map(fn (int $value, string $label): array => [
            'label' => $label.' sessão(ões)', 'value' => $value, 'formatted' => AnalyticsFormat::number($value),
            'percent' => ($value / $total) * 100, 'meta' => 'visitantes',
        ])->values()->all();
    }

    /** @return list<array{label: string, value: int, formatted: string, percent: float, meta: string}> */
    private function weekdayDistribution(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $rows = $this->sessions($period, $filters)->select('date')->selectRaw('COUNT(*) AS total')->groupBy('date')->get();
        $labels = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        $counts = array_fill_keys($labels, 0);
        foreach ($rows as $row) {
            $day = CarbonImmutable::parse($row->date, (string) config('app.timezone'))->dayOfWeek;
            $counts[$labels[$day]] += (int) $row->total;
        }
        $total = max(1, array_sum($counts));

        return collect($counts)->map(fn (int $value, string $label): array => [
            'label' => $label, 'value' => $value, 'formatted' => AnalyticsFormat::number($value),
            'percent' => ($value / $total) * 100, 'meta' => 'sessões',
        ])->values()->all();
    }

    private function sessionHours(AnalyticsPeriod $period, AnalyticsFilters $filters): array
    {
        $rows = $this->sessions($period, $filters)->selectRaw('SUBSTR(started_at, 1, 13) AS utc_hour, COUNT(*) AS total')
            ->groupBy('utc_hour')->get();
        $counts = array_fill(0, 24, 0);
        foreach ($rows as $row) {
            $local = CarbonImmutable::parse($row->utc_hour.':00:00', 'UTC')->timezone((string) config('app.timezone'));
            $counts[$local->hour] += (int) $row->total;
        }
        $total = max(1, array_sum($counts));

        return collect($counts)->map(fn (int $count, int $hour): array => [
            'label' => sprintf('%02dh', $hour), 'value' => $count, 'formatted' => AnalyticsFormat::number($count),
            'percent' => 100 * $count / $total, 'meta' => 'sessões',
        ])->filter(fn (array $row): bool => $row['value'] > 0)->values()->all();
    }

    /** @return array<string, mixed> */
    private function coverage(AnalyticsPeriod $period): array
    {
        if ($this->history === null) {
            $bounds = [];
            foreach (['analytics_daily_sessions', 'analytics_daily_events'] as $table) {
                $bounds[] = DB::table($table)->selectRaw('MIN(date) AS first_date, MAX(date) AS last_date, MAX(consolidated_at) AS updated_at')->first();
            }
            $this->history = [collect($bounds)->pluck('first_date')->filter()->min(), collect($bounds)->pluck('last_date')->max(), collect($bounds)->pluck('updated_at')->max()];
        }
        [$first, $last, $lastUpdated] = $this->history;
        $today = CarbonImmutable::now((string) config('app.timezone'))->toDateString();

        return [
            'first_date' => $first,
            'last_date' => $last,
            'last_updated_at' => $lastUpdated,
            'has_data' => $first !== null,
            'insufficient' => $first === null || $period->startDate() < $first,
            'previous_insufficient' => $first === null || $period->previousStart->toDateString() < $first,
            'stale' => $last === null || $last < $today,
        ];
    }

    private function coverageNote(AnalyticsPeriod $period): string
    {
        $coverage = $this->coverage($period);
        if (! $coverage['has_data']) {
            return 'Ainda não há dados consolidados. A coleta depende de consentimento e a consolidação roda a cada 15 minutos.';
        }
        if ($coverage['insufficient']) {
            return 'O histórico consolidado começa em '.CarbonImmutable::parse((string) $coverage['first_date'])->format('d/m/Y').'; o período solicitado é maior do que a retenção disponível.';
        }
        if ($coverage['stale']) {
            return 'Última data com atividade consolidada: '.CarbonImmutable::parse((string) $coverage['last_date'])->format('d/m/Y').'. Confira o Diagnóstico para verificar se o agendador está em dia.';
        }

        return 'Dados consolidados a cada 15 minutos. Tempo real usa eventos brutos.';
    }

    private function kpi(string $label, string $value, ?float $trend, string $description, bool $higherIsBetter = true): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'description' => $description,
            'trend' => AnalyticsFormat::trend($trend, $higherIsBetter),
        ];
    }

    private function variation(int|float|null $current, int|float|null $previous): ?float
    {
        return AnalyticsFormat::variation($current, $previous);
    }

    private function deviceLabel(?string $value): string
    {
        return match ($value) {
            'mobile' => 'Celular',
            'tablet' => 'Tablet',
            'desktop' => 'Computador',
            null, '' => 'Não identificado',
            default => $value,
        };
    }
}
