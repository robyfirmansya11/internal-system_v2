<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;

class AttendanceDashboardService
{
    public static function summary(): array
    {
        $totalEmployees = User::count();
        $query = Attendance::whereDate('date', today());
        $presentToday = (clone $query)->where('status', 'present')->count();
        $lateToday = (clone $query)->where('status', 'late')->count();
        $checkedInToday = (clone $query)->whereNotNull('clock_in')->count();
        $pendingCheckIn = $totalEmployees - $checkedInToday;

        return compact('totalEmployees', 'presentToday', 'lateToday', 'checkedInToday', 'pendingCheckIn');
    }

    public static function absentUsers()
    {
        $clockedIn = Attendance::whereDate('date', today())->whereNotNull('clock_in')->pluck('user_id');
        return User::with('departments')->get()->whereNotIn('id', $clockedIn)->values();
    }

    public static function chartData(): array
    {
        $days = collect();

        for ($i = 13; $i >= 0; $i--) {
            $days->push(Carbon::today()->subDays($i));
        }

        $labels = $days->map(fn ($d) => $d->format('d M'))->toArray();

        $present = $days->map(fn ($d) => Attendance::whereDate('date', $d)
            ->where('status', 'present')
            ->count()
        )->toArray();

        $late = $days->map(fn ($d) => Attendance::whereDate('date', $d)
            ->where('status', 'late')
            ->count()
        )->toArray();

        $absent = $days->map(fn ($d) => Attendance::whereDate('date', $d)
            ->where('status', 'absent')
            ->count()
        )->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Present',
                    'data' => $present,
                    'backgroundColor' => 'rgba(34, 197, 94, 0.2)',
                    'borderColor' => '#22c55e',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Late',
                    'data' => $late,
                    'backgroundColor' => 'rgba(245, 158, 11, 0.2)',
                    'borderColor' => '#f59e0b',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Absent',
                    'data' => $absent,
                    'backgroundColor' => 'rgba(239, 68, 68, 0.2)',
                    'borderColor' => '#ef4444',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],
            'labels' => $labels,
        ];
    }

}
