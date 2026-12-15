<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObjects;

use Carbon\CarbonImmutable;

final class AnalyticsPeriod
{
    public const PRESETS = [
        'today' => 'Hoje',
        'yesterday' => 'Ontem',
        '7d' => 'Últimos 7 dias',
        '15d' => 'Últimos 15 dias',
        '30d' => 'Últimos 30 dias',
        '90d' => 'Últimos 90 dias',
        'month' => 'Mês atual',
        'last_month' => 'Mês anterior',
        'custom' => 'Personalizado',
    ];

    private function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly CarbonImmutable $previousStart,
        public readonly CarbonImmutable $previousEnd,
        public readonly string $label,
        public readonly string $previousLabel,
        public readonly string $preset,
    ) {}

    public static function fromPreset(string $preset, ?string $customStart = null, ?string $customEnd = null): self
    {
        $timezone = (string) config('app.timezone', 'America/Sao_Paulo');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $preset = array_key_exists($preset, self::PRESETS) ? $preset : '30d';

        [$start, $end] = match ($preset) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            '7d' => [$today->subDays(6), $today],
            '15d' => [$today->subDays(14), $today],
            '90d' => [$today->subDays(89), $today],
            'month' => [$today->startOfMonth(), $today],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            'custom' => self::customRange($today, $customStart, $customEnd),
            default => [$today->subDays(29), $today],
        };

        $days = max(1, (int) $start->diffInDays($end) + 1);
        $previousEnd = $start->subDay();
        $previousStart = $previousEnd->subDays($days - 1);

        return new self(
            $start,
            $end,
            $previousStart,
            $previousEnd,
            self::labelFor($preset, $start, $end),
            $previousStart->format('d/m/Y').' a '.$previousEnd->format('d/m/Y'),
            $preset,
        );
    }

    public function previous(): self
    {
        return new self(
            $this->previousStart,
            $this->previousEnd,
            $this->previousStart->subDays(max(1, (int) $this->previousStart->diffInDays($this->previousEnd) + 1)),
            $this->previousStart->subDay(),
            $this->previousLabel,
            '',
            'previous',
        );
    }

    public function startDate(): string
    {
        return $this->start->toDateString();
    }

    public function endDate(): string
    {
        return $this->end->toDateString();
    }

    public function days(): int
    {
        return max(1, (int) $this->start->diffInDays($this->end) + 1);
    }

    /** @return list<string> */
    public function dates(): array
    {
        $dates = [];
        for ($date = $this->start; $date->lte($this->end); $date = $date->addDay()) {
            $dates[] = $date->toDateString();
        }

        return $dates;
    }

    public function isLong(): bool
    {
        return $this->days() > 90;
    }

    /** @return array{start: string, end: string, label: string, previous_start: string, previous_end: string, previous_label: string, days: int, preset: string} */
    public function toArray(): array
    {
        return [
            'start' => $this->startDate(),
            'end' => $this->endDate(),
            'label' => $this->label,
            'previous_start' => $this->previousStart->toDateString(),
            'previous_end' => $this->previousEnd->toDateString(),
            'previous_label' => $this->previousLabel,
            'days' => $this->days(),
            'preset' => $this->preset,
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private static function customRange(CarbonImmutable $today, ?string $customStart, ?string $customEnd): array
    {
        $start = self::parseDate($customStart) ?? $today->subDays(29);
        $end = self::parseDate($customEnd) ?? $today;

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        if ($end->gt($today)) {
            $end = $today;
        }
        if ($start->gt($end)) {
            $start = $end;
        }

        // The consolidated history is intentionally bounded to avoid accidental full-history scans.
        if ((int) $start->diffInDays($end) > 729) {
            $start = $end->subDays(729);
        }

        return [$start, $end];
    }

    private static function parseDate(?string $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, (string) config('app.timezone', 'America/Sao_Paulo'));

            return $date && $date->format('Y-m-d') === $value ? $date->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function labelFor(string $preset, CarbonImmutable $start, CarbonImmutable $end): string
    {
        if ($preset === 'custom' || $preset === 'today' || $preset === 'yesterday') {
            return $start->isSameDay($end)
                ? $start->format('d/m/Y')
                : $start->format('d/m/Y').' a '.$end->format('d/m/Y');
        }

        return self::PRESETS[$preset] ?? 'Período';
    }
}
