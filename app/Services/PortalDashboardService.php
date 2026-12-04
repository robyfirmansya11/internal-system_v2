<?php

namespace App\Services;

use App\Models\User;
use App\Filament\Widgets\AttendanceTodayWidget;
use App\Filament\Widgets\QuickActionsWidget;
use Filament\Panel;

class PortalDashboardService
{
    public function data(User $user, Panel $panel): array
    {
        $canSeeAttendance = AttendanceTodayWidget::canView();
        $createUrls = collect($panel->getResources())->filter(fn ($resource) => isset($resource::getPages()['create']) && $resource::canCreate())
            ->map(fn ($resource) => $resource::getUrl('create', panel: 'portal'));
        $quickActions = collect(app(QuickActionsWidget::class)->getActions())->map(function ($action) {
            $action['url'] = route(str_replace('filament.admin.', 'filament.portal.', $action['route']));
            return $action;
        })->filter(fn ($action) => $createUrls->contains($action['url']))->values();

        return [
            'attendance' => $canSeeAttendance ? AttendanceDashboardService::summary() : null,
            'absentUsers' => $canSeeAttendance ? AttendanceDashboardService::absentUsers() : collect(),
            'attendanceChart' => $canSeeAttendance ? AttendanceDashboardService::chartData() : null,
            'personalApprovals' => $user->isUser(),
            'approvalCounts' => ApprovalDashboardService::pendingCounts($user, $user->isUser()),
            'pendingApprovals' => ApprovalDashboardService::pendingItems($user, 15, $user->isUser()),
            'activity' => ApprovalDashboardService::recentActivity($user, 15),
            'distribution' => ApprovalDashboardService::statusDistributionThisMonth(),
            'quickActions' => $quickActions,
        ];
    }
}
