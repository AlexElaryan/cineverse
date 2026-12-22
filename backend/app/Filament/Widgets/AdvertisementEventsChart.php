<?php

namespace App\Filament\Widgets;

use App\Models\AdEvent;
use App\Support\AdminAccess;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class AdvertisementEventsChart extends ChartWidget
{
    protected ?string $heading = 'Advertisement impressions and clicks';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $from = now()->subDays(13)->startOfDay();
        $rows = AdEvent::query()
            ->selectRaw('DATE(occurred_at) as event_day, event_type, COUNT(*) as total')
            ->where('occurred_at', '>=', $from)
            ->whereIn('event_type', ['impression', 'click'])
            ->groupBy('event_day', 'event_type')
            ->get();

        $days = collect(range(0, 13))
            ->map(fn (int $offset) => $from->copy()->addDays($offset)->toDateString());
        $counts = $rows->groupBy('event_type');

        return [
            'datasets' => [
                [
                    'label' => 'Impressions',
                    'data' => $days->map(fn (string $day) => (int) ($counts->get('impression')?->firstWhere('event_day', $day)?->total ?? 0))->all(),
                    'borderColor' => '#f43f5e',
                ],
                [
                    'label' => 'Clicks',
                    'data' => $days->map(fn (string $day) => (int) ($counts->get('click')?->firstWhere('event_day', $day)?->total ?? 0))->all(),
                    'borderColor' => '#38bdf8',
                ],
            ],
            'labels' => $days->map(fn (string $day) => Carbon::parse($day)->format('M j'))->all(),
        ];
    }
}
