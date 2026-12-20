<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

use App\Actions\Analytics\BuildAnalyticsDiagnostics;
use App\Domain\Access\AdminPermissions;
use Filament\Pages\Page;

final class Diagnostics extends Page
{
    protected static ?string $title = 'Diagnóstico';

    protected static ?string $navigationLabel = 'Diagnóstico';

    protected static ?string $slug = 'analytics-diagnostico';

    protected static string|\UnitEnum|null $navigationGroup = 'Analytics';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.analytics.diagnostics';

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::ANALYTICS_VIEW);
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        return ['diagnostics' => app(BuildAnalyticsDiagnostics::class)->execute()];
    }
}
