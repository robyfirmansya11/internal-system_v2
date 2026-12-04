<?php

namespace App\Services;

use App\Models\MealClaim;
use App\Models\User;
use App\Notifications\SubmissionEmailNotification;
use Illuminate\Database\Eloquent\Model;

class SubmissionEmailService
{
    public function send(Model $record, bool $created): void
    {
        app(SubmissionInboxService::class)->send($record, $created);

        if (! config('workflow.email_enabled') || ! $record->user || $record->status === 'Draft') {
            return;
        }

        $module = collect(ApprovalDashboardService::modules())->firstWhere('model', $record::class);
        $label = $record instanceof MealClaim ? 'Meal Claim' : ($module['label'] ?? class_basename($record));
        $route = $record instanceof MealClaim ? 'filament.portal.resources.meal-claims.index' : str_replace('filament.admin.', 'filament.portal.', $module['route'] ?? 'portal.dashboard');
        $url = route($route);
        $makeNotification = function (bool $needsAction) use ($record, $label, $url, $created) {
            $notification = new SubmissionEmailNotification(
                $label, (string) $record->getKey(), $record->user->name,
                (string) $record->status, (int) $record->approval_level, $url, $needsAction, $created,
            );
            if ($record instanceof \App\Models\FormCuti && in_array($record->status, ['Submitted', 'Pending Approval'], true)) {
                $notification->leaveDeadline = $record->created_at->copy()->addHours(24)->format('d M Y, H:i T');
            }
            return $notification;
        };

        // Snapshot this event, so delayed delivery never reports a later status as this one.
        $record->user->notify($makeNotification(false));
        $seen = [strtolower(trim((string) $record->user->email)) => true];
        if (! in_array($record->status, ['Pending Approval', 'Submitted', 'Receipt Received', 'Verified', 'Approved'], true)) {
            return;
        }

        User::query()->where('id', '!=', $record->user_id)->whereNotNull('email')->chunkById(200, function ($users) use ($record, $makeNotification, &$seen) {
            foreach ($users as $user) {
                $eligible = $record instanceof MealClaim
                    ? match ($record->status) {
                        'Submitted', 'Receipt Received' => $record->canBeManagedBy($user),
                        'Verified' => $record->canBeApprovedBy($user),
                        'Approved' => $record->canBePaidBy($user),
                        default => false,
                    }
                    : ($record->status === 'Pending Approval' && $record->canBeApprovedBy($user));
                $email = strtolower(trim((string) $user->email));
                if (! $eligible || isset($seen[$email]) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                $seen[$email] = true;
                $notification = $makeNotification(true);
                $notification->approvalLinks = app(EmailApprovalService::class)->issue($record, $user);
                $user->notify($notification);
            }
        });
    }
}
