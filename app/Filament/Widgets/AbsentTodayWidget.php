<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class AbsentTodayWidget extends Widget
{
    protected string $view = 'filament.widgets.absent-today-widget';

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 12;

    public function getAbsentUsers()
    {
        return \App\Services\AttendanceDashboardService::absentUsers();
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user?->isSuperadmin() || $user?->isHRD();
    }
}
