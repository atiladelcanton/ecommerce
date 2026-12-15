<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

use App\Actions\Analytics\BuildAnalyticsReport;
use App\Domain\Access\AdminPermissions;
use App\Domain\Analytics\ValueObjects\AnalyticsFilters;
use App\Domain\Analytics\ValueObjects\AnalyticsPeriod;
use App\Support\Analytics\AnalyticsFormat;
use Filament\Pages\Page;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

abstract class BaseAnalyticsPage extends Page
{
    use WithPagination;

    protected static string|\UnitEnum|null $navigationGroup = 'Analytics';

    protected static ?string $analyticsDescription = null;

    protected string $view = 'filament.pages.analytics.report';

    public string $period = '30d';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public bool $compare = true;

    public ?string $source = null;

    public ?string $medium = null;

    public ?string $campaign = null;

    public ?string $country = null;

    public ?string $region = null;

    public ?string $city = null;

    public ?string $device = null;

    public ?string $browser = null;

    public ?string $productId = null;

    public ?string $categoryId = null;

    public ?string $eventName = null;

    #[Locked]
    public ?int $sortColumn = null;

    #[Locked]
    public bool $sortDescending = false;

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->normalizeDates();
    }

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::ANALYTICS_VIEW);
    }

    public function getSubheading(): ?string
    {
        return static::$analyticsDescription;
    }

    public function updatedPeriod(): void
    {
        if ($this->period === 'custom') {
            $today = now((string) config('app.timezone'))->toDateString();
            $this->startDate ??= now((string) config('app.timezone'))->subDays(29)->toDateString();
            $this->endDate ??= $today;
        } else {
            $this->startDate = null;
            $this->endDate = null;
        }
    }

    public function applyFilters(): void
    {
        $this->validate([
            'period' => ['required', 'in:'.implode(',', array_keys(AnalyticsPeriod::PRESETS))],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'period.in' => 'Selecione um período válido.',
            'startDate.date_format' => 'Informe a data inicial no formato correto.',
            'endDate.date_format' => 'Informe a data final no formato correto.',
        ]);

        if ($this->period === 'custom' && ($this->startDate === null || $this->endDate === null)) {
            $this->addError('startDate', 'Informe as duas datas do período personalizado.');

            return;
        }
        if ($this->period === 'custom' && $this->startDate > $this->endDate) {
            $this->addError('endDate', 'A data final deve ser igual ou posterior à inicial.');

            return;
        }

        $this->resetErrorBag();
        $this->resetPage('analyticsPage');
    }

    public function resetFilters(): void
    {
        $this->reset([
            'period', 'startDate', 'endDate', 'source', 'medium', 'campaign', 'country', 'region',
            'city', 'device', 'browser', 'productId', 'categoryId', 'eventName',
        ]);
        $this->period = '30d';
        $this->compare = true;
        $this->resetErrorBag();
        $this->resetPage('analyticsPage');
        $this->reset(['sortColumn', 'sortDescending']);
    }

    public function sortTable(int $column): void
    {
        abort_unless(static::canAccess(), 403);
        if (! $this->showFilters() || $column < 0 || $column > 15) {
            return;
        }
        $this->sortDescending = $this->sortColumn === $column && ! $this->sortDescending;
        $this->sortColumn = $column;
        $this->resetPage('analyticsPage');
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);
        $report = app(BuildAnalyticsReport::class);
        $period = $this->analyticsPeriod();
        $filters = $this->analyticsFilters();

        $data = $report->{$this->reportName()}($period, $filters);
        $showComparison = $this->showFilters() && $this->compare;
        if (! $showComparison || $data['coverage']['previous_insufficient']) {
            foreach ($data['kpis'] as $index => $kpi) {
                $data['kpis'][$index]['trend'] = null;
            }
        }
        if ($this->showFilters() && isset($data['table'])) {
            $rows = collect($data['table']['rows']);
            if (isset($data['table']['columns'][$this->sortColumn])) {
                $rows = $rows->sort(function (array $a, array $b): int {
                    return ($this->sortDescending ? -1 : 1) * AnalyticsFormat::compareCells($a[$this->sortColumn], $b[$this->sortColumn]);
                })->values();
            }
            $page = max(1, min(max(1, (int) ceil($rows->count() / 15)), (int) $this->getPage('analyticsPage')));
            $data['table']['rows'] = $rows->forPage($page, 15)->values()->all();
            $data['table']['pagination'] = new LengthAwarePaginator($data['table']['rows'], $rows->count(), 15, $page, [
                'pageName' => 'analyticsPage',
            ]);
        }

        return [
            'pageKey' => $this->reportName(),
            'report' => $data,
            'filterOptions' => $this->showFilters() ? $report->filterOptions() : [],
            'periodLabel' => $period->label,
            'previousLabel' => $period->previousLabel,
            'compare' => $showComparison,
            'comparison' => $showComparison ? $report->comparison($period, $filters) : [],
            'showFilters' => $this->showFilters(),
            'sortColumn' => $this->sortColumn,
            'sortDescending' => $this->sortDescending,
        ];
    }

    protected function showFilters(): bool
    {
        return true;
    }

    protected function analyticsPeriod(): AnalyticsPeriod
    {
        return AnalyticsPeriod::fromPreset($this->period, $this->startDate, $this->endDate);
    }

    protected function analyticsFilters(): AnalyticsFilters
    {
        return AnalyticsFilters::fromArray([
            'source' => $this->source,
            'medium' => $this->medium,
            'campaign' => $this->campaign,
            'country' => $this->country,
            'region' => $this->region,
            'city' => $this->city,
            'device' => $this->device,
            'browser' => $this->browser,
            'productId' => $this->productId,
            'categoryId' => $this->categoryId,
            'eventName' => $this->eventName,
        ]);
    }

    private function normalizeDates(): void
    {
        if ($this->period === 'custom') {
            $today = now((string) config('app.timezone'))->toDateString();
            $this->startDate ??= now((string) config('app.timezone'))->subDays(29)->toDateString();
            $this->endDate ??= $today;
        }
    }

    abstract protected function reportName(): string;
}
