<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

class AttendanceChartWidget extends ChartWidget
{
    protected ?string $heading = 'Attendance — Last 14 Days';

    protected int|string|array $columnSpan = 12;

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        return \App\Services\AttendanceDashboardService::chartData();
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'color' => 'rgb(156, 163, 175)',
                        'padding' => 20,
                    ],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1,
                        'color' => 'rgb(156, 163, 175)',
                    ],
                    'grid' => [
                        'color' => 'rgba(156, 163, 175, 0.1)',
                    ],
                ],
                'x' => [
                    'ticks' => [
                        'color' => 'rgb(156, 163, 175)',
                        'maxRotation' => 45,
                    ],
                    'grid' => [
                        'display' => false,
                    ],
                ],
            ],
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user?->isSuperadmin() || $user?->isHRD();
    }
}
