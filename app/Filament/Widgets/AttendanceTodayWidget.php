<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AttendanceTodayWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 12;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $user = auth()->user();

        if (! ($user->isSuperadmin() || $user->isHRD())) {
            return [];
        }

        [
            'totalEmployees' => $totalEmployees,
            'presentToday' => $presentToday,
            'lateToday' => $lateToday,
            'checkedInToday' => $checkedInToday,
            'pendingCheckIn' => $pendingCheckIn,
        ] = \App\Services\AttendanceDashboardService::summary();

        return [
            Stat::make('Present Today', $presentToday)
                ->description(__('On time'))
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success')
                ->chart([
                    $presentToday,
                    max(0, $presentToday - 1),
                    max(0, $presentToday - 2),
                ]),

            Stat::make('Late Arrivals', $lateToday)
                ->description(__('After 08:30 AM'))
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('warning'),

            Stat::make('Pending Check-In', $pendingCheckIn)
                ->description("Out of {$totalEmployees} employees")
                ->descriptionIcon('heroicon-o-user-minus')
                ->color($pendingCheckIn > 0 ? 'danger' : 'success'),

            Stat::make('Checked In Today', $checkedInToday)
                ->description(today()->format('l, d F Y'))
                ->descriptionIcon('heroicon-o-calendar-days')
                ->color('info'),
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user?->isSuperadmin() || $user?->isHRD();
    }
}
