<?php
namespace App\Services;

use App\Models\{EmailApprovalLink, FormCuti, MealClaim, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class EmailApprovalService
{
    public function eligible(Model $record, User $user): bool
    {
        if ((int) $record->user_id === (int) $user->id || ! $user->canAccessPanel(\Filament\Facades\Filament::getPanel('portal'))) return false;
        if ($record instanceof MealClaim) return $record->status === 'Verified' && $record->canBeApprovedBy($user);
        if ($record->status !== 'Pending Approval' || ! $record->canBeApprovedBy($user)) return false;
        if ((int) $record->approval_level === 1) return $user->isSuperuser();
        if ($record instanceof FormCuti && (int) $record->approval_level === 3) return $user->isHRD();
        return true;
    }

    public function issue(Model $record, User $user): array
    {
        if (! $this->eligible($record, $user)) return [];
        $token = Str::random(64);
        $expires = $record instanceof FormCuti ? $record->created_at->copy()->addHours(24) : null;
        EmailApprovalLink::create([
            'token_hash' => hash('sha256', $token), 'user_id' => $user->id,
            'document_type' => $record::class, 'document_id' => $record->id,
            'status' => $record->status, 'approval_level' => $record->approval_level,
            'expires_at' => $expires,
        ]);
        return collect(['approve', 'reject', 'view'])->mapWithKeys(fn ($action) => [$action => URL::signedRoute('portal.email-approval', ['token' => $token, 'action' => $action], $expires)])->all();
    }

    public function revoke(Model $record): void
    {
        EmailApprovalLink::where('document_type', $record::class)->where('document_id', $record->id)->whereNull('used_at')->update(['used_at' => now()]);
    }

    public function record(EmailApprovalLink $link, bool $lock = false): Model
    {
        $allowed = array_column(ApprovalDashboardService::modules(), 'model');
        $allowed[] = MealClaim::class;
        abort_unless(in_array($link->document_type, $allowed, true), 404);
        return $link->document_type::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($link->document_id);
    }

    public function validate(EmailApprovalLink $link, Model $record, User $user): void
    {
        abort_unless((int) $link->user_id === (int) $user->id, 403, 'This link is intended for a different account.');
        abort_if($link->used_at || $link->expires_at?->isPast(), 409, 'This link has already been used or has expired. Open the dashboard for the latest status.');
        abort_unless($record->status === $link->status && (int) $record->approval_level === (int) $link->approval_level, 409, 'The approval stage of this request has changed.');
        abort_unless($this->eligible($record, $user), 403, 'You are not authorized to act at this stage.');
    }

    public function decide(Model $record, User $user, string $action, ?string $note): bool
    {
        if ($record instanceof MealClaim) return $action === 'reject' ? $record->rejectClaim($user, $note) : $record->approve($user);
        if ($action === 'reject') return $record->reject($user, $note);
        if ($record instanceof FormCuti && (int) $record->approval_level === 2) return $record->approveByFinanceManager($user);
        return (int) $record->approval_level === 1 ? $record->approveByAtasan($user) : $record->approveByAdmin($user);
    }
}
