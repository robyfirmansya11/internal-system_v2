<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Kasbon;
use App\Models\User;
use Tests\TestCase;

class RejectedPdfStatusTest extends TestCase
{
    public function test_rejected_loan_preserves_actual_review_history_and_final_status(): void
    {
        $owner = (new User)->forceFill(['id' => 1, 'name' => 'Example Employee', 'jabatan' => 'Staff']);
        $owner->setRelation('profile', null)->setRelation('departments', collect());
        $record = (new Kasbon)->forceFill(['id' => 42, 'user_id' => 1, 'tanggal' => today(), 'status' => 'Rejected', 'approval_level' => -1, 'jumlah_dana' => 1000, 'terbilang' => 'One Thousand Rupiah', 'approved_by_manager' => null, 'rejected_note' => 'Please revise']);
        $record->setRelation('user', $owner)->setRelation('department', new Department(['nama_department' => 'Operations']))->setRelation('company', null)->setRelation('approver', null)->setRelation('approverManager', null)->setRelation('rejector', null)->setRelation('cancelledBy', null);
        $review = (new \App\Models\ApprovalHistory)->forceFill(['id' => 10, 'user_id' => 2, 'action' => 'Checked', 'actor_name' => 'Example Reviewer', 'actor_position' => 'Manager', 'created_at' => now()]);
        $reject = (new \App\Models\ApprovalHistory)->forceFill(['id' => 11, 'user_id' => 3, 'action' => 'Rejected', 'actor_name' => 'Example Rejector', 'actor_position' => 'Director', 'created_at' => now(), 'note' => 'Please revise']);
        $review->setRelation('user', null);
        $reject->setRelation('user', null);
        $record->setRelation('approvalHistories', new \Illuminate\Database\Eloquent\Collection([$review, $reject]));
        $html = view('pdf.kasbon-pdf', compact('record'))->render();
        $this->assertStringNotContainsString('DOCUMENT STATUS', $html);
        $this->assertStringContainsString(now()->format('d M Y, H:i'), $html);
        $this->assertStringContainsString(config('app.timezone'), $html);
        $this->assertStringContainsString('Reviewed by', $html);
        $this->assertStringContainsString('Example Reviewer', $html);
        $this->assertSame(1, substr_count($html, 'Rejected by'));
        $this->assertStringContainsString('Not processed', $html);
        $this->assertStringContainsString('Verify document', $html);
        $this->assertStringNotContainsString('Awaiting approval', $html);
        $this->assertSame('Checked', $review->action);
        $record->status = 'Pending Approval';
        $record->approval_level = 1;
        $record->setRelation('approvalHistories', new \Illuminate\Database\Eloquent\Collection);
        $this->assertStringContainsString('Awaiting review', view('pdf.kasbon-pdf', compact('record'))->render());
    }
}
