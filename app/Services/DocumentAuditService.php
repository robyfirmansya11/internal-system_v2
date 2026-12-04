<?php

namespace App\Services;

use App\Models\MealClaim;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocumentAuditService
{
    public function models(): array
    {
        return collect(ApprovalDashboardService::modules())->pluck('model')->push(MealClaim::class)
            ->mapWithKeys(fn ($class) => [Str::kebab(class_basename($class)) => $class])->all();
    }

    public function data(Model $record): array
    {
        $type = Str::kebab(class_basename($record));
        $reference = strtoupper($type).'-'.$record->id;
        $rows = [];
        $rows[] = ['action' => 'Submitted by', 'name' => $record->user?->name ?? 'Unknown', 'position' => $record->user?->jabatan ?? '—', 'date' => $record->created_at?->format('d M Y, H:i'), 'reference' => $reference, 'note' => null];
        $histories = $record->loadMissing('approvalHistories.user')->approvalHistories->sortBy('id');
        if ($histories->contains(fn ($entry) => in_array($entry->action, ['Submitted', 'Submitted and approved'], true))) {
            $rows = [];
        }
        foreach ($histories as $entry) {
            $action = match ($entry->action) {
                'Submitted' => 'Submitted by','Submitted and approved' => 'Submitted and approved by','Checked' => 'Reviewed by','Approved' => 'Approved by','Rejected' => 'Rejected by','Cancelled' => 'Cancelled by','Verified' => 'Verified by','Paid' => 'Paid by',default => $entry->action
            };
            $rows[] = ['action' => $action, 'name' => $entry->actor_name ?? $entry->user?->name ?? 'Unknown', 'position' => $entry->actor_name !== null ? ($entry->actor_position ?? '—') : ($entry->user?->jabatan ?? 'Historical role not recorded'), 'date' => $entry->created_at?->format('d M Y, H:i'), 'reference' => 'APR-'.str_pad((string) $entry->id, 6, '0', STR_PAD_LEFT), 'note' => $entry->note];
        }
        // Older workflows did not always write history. Show recorded actor/time without inventing audit IDs or historical roles.
        foreach ([['approved_by_manager', 'approved_manager_at', 'Reviewed by'], ['approved_by_finance_manager', 'approved_finance_manager_at', 'Reviewed by'], ['approved_by', 'approved_at', 'Approved by'], ['rejected_by', 'rejected_at', 'Rejected by']] as [$actorField,$dateField,$label]) {
            $actorId = $record->getAttribute($actorField);
            if (! $actorId || $histories->contains(fn ($h) => (int) $h->user_id === (int) $actorId && ($label === 'Rejected by' ? $h->action === 'Rejected' : in_array($h->action, ['Checked', 'Approved', 'Submitted and approved'])))) {
                continue;
            }
            $actor = User::find($actorId);
            $date = $record->getAttribute($dateField);
            $rows[] = ['action' => $label, 'name' => $actor?->name ?? 'Unknown', 'position' => $actor?->jabatan ?? 'Historical role not recorded', 'date' => $date ? \Illuminate\Support\Carbon::parse($date)->format('d M Y, H:i') : null, 'reference' => 'Legacy record', 'note' => $label === 'Rejected by' ? $record->getAttribute('rejected_note') : null];
        }
        if ($record->status === 'Rejected') {
            $rows[] = ['action' => 'Not processed — request rejected', 'name' => 'Remaining steps', 'position' => '—', 'date' => null, 'reference' => '—', 'note' => null];
        } elseif (in_array($record->status, ['Submitted', 'Pending Approval', 'Verified'], true)) {
            $rows[] = ['action' => (int) $record->approval_level === 1 ? 'Awaiting review' : 'Awaiting approval', 'name' => 'Current stage', 'position' => '—', 'date' => null, 'reference' => '—', 'note' => null];
        }

        // Presentation metadata: request department for the submitter, a single role for managers.
        foreach ($rows as &$row) {
            $isSubmission = in_array($row['action'], ['Submitted by', 'Submitted and approved by'], true);
            $isManager = str_contains(strtolower($row['position']), 'manager');
            $row['department'] = null;
            if ($isManager) {
                $row['position'] = 'Manager';
            } elseif ($isSubmission) {
                $row['department'] = $record->department?->nama_department ?? $record->user?->department;
            }
        }
        unset($row);

        return ['reference' => $reference, 'status' => $record->status, 'rows' => $rows, 'url' => route('documents.verify', ['type' => $type, 'id' => $record->id])];
    }
}
