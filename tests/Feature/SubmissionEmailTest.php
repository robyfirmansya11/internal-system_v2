<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\{Company, Department, EmployeeProfile, Kasbon, FormCuti, MealClaim, User};
use App\Notifications\SubmissionEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Notification};
use Tests\TestCase;

class SubmissionEmailTest extends TestCase
{
    use RefreshDatabase;

    private function loan(User $owner, array $attributes = []): Kasbon
    {
        return Kasbon::create(array_merge([
            'company_id' => Company::create(['nama' => 'Example', 'kode' => 'EX'])->id,
            'department_id' => Department::create(['nama_department' => 'Operations'])->id,
            'user_id' => $owner->id, 'tanggal' => today(), 'keterangan' => 'Testing',
            'jumlah_dana' => 1000, 'terbilang' => 'One thousand', 'informasi_transfer' => 'Test',
            'status' => 'Pending Approval', 'approval_level' => 1,
        ], $attributes));
    }

    public function test_submission_and_each_approval_stage_notify_only_owner_and_current_approver(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['level' => Role::User, 'jabatan' => 'Staff']);
        $manager = User::factory()->create(['level' => Role::Superuser, 'jabatan' => 'Manager']);
        $finance = User::factory()->create(['level' => Role::Admin, 'jabatan' => 'Finance Manager']);
        $other = User::factory()->create(['level' => Role::Admin, 'jabatan' => 'HRD']);
        EmployeeProfile::create(['user_id' => $owner->id, 'atasan_id' => $manager->id]);
        $record = $this->loan($owner);
        Notification::assertSentTo($owner, SubmissionEmailNotification::class, fn ($n) => $n->created && ! $n->needsAction);
        Notification::assertSentTo($manager, SubmissionEmailNotification::class, fn ($n) => $n->needsAction && $n->level === 1);
        Notification::assertNotSentTo([$finance, $other], SubmissionEmailNotification::class);

        Notification::fake();
        $record->update(['keterangan' => 'Edited']);
        Notification::assertNothingSent();
        $this->assertTrue($record->approveByAtasan($manager));
        Notification::assertSentTo($owner, SubmissionEmailNotification::class);
        Notification::assertSentTo($finance, SubmissionEmailNotification::class, fn ($n) => $n->level === 2 && $n->needsAction);
        Notification::assertNotSentTo([$manager, $other], SubmissionEmailNotification::class);

        Notification::fake();
        $this->assertTrue($record->approveByAdmin($finance));
        Notification::assertSentTo($owner, SubmissionEmailNotification::class, fn ($n) => $n->status === 'Approved');
        Notification::assertNotSentTo([$manager, $finance, $other], SubmissionEmailNotification::class);
        $record->save();
        Notification::assertSentToTimes($owner, SubmissionEmailNotification::class, 1);
    }

    public function test_leave_override_and_meal_workflows_are_covered_by_model_events(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['level' => Role::User, 'jabatan' => 'Staff']);
        $hr = User::factory()->create(['level' => Role::Admin, 'jabatan' => 'HRD']);
        $finance = User::factory()->create(['level' => Role::Superuser, 'jabatan' => 'Finance Manager']);
        $department = Department::create(['nama_department' => 'Operations']);
        $leave = FormCuti::create(['user_id' => $owner->id, 'department_id' => $department->id, 'tahun' => now()->year, 'tanggal_mulai' => today(), 'tanggal_selesai' => today(), 'jumlah_hari' => 1, 'jenis_cuti' => 'Tahunan', 'alasan' => 'Testing', 'status' => 'Pending Approval', 'approval_level' => 3]);
        Notification::assertSentTo($hr, SubmissionEmailNotification::class, fn ($n) => $n->needsAction);
        Notification::assertNotSentTo($finance, SubmissionEmailNotification::class);
        Notification::fake();
        $leave->update(['status' => 'Rejected', 'approval_level' => -1]);
        Notification::assertSentTo($owner, SubmissionEmailNotification::class, fn ($n) => $n->status === 'Rejected');
        Notification::assertNotSentTo($hr, SubmissionEmailNotification::class);
        Notification::fake();
        MealClaim::create(['user_id' => $owner->id, 'department_id' => $department->id, 'company_id' => Company::create(['nama'=>'Example','kode'=>'EX'])->id, 'claim_date' => today(), 'status' => 'Verified', 'approval_level' => 1]);
        Notification::assertSentTo($finance, SubmissionEmailNotification::class, fn ($n) => $n->needsAction && $n->document === 'Meal Claim');
        Notification::assertNotSentTo($hr, SubmissionEmailNotification::class);
    }

    public function test_notification_is_after_commit_and_contains_safe_portal_link(): void
    {
        $n = new SubmissionEmailNotification('Loan Note', '42', 'Employee', 'Pending Approval', 1, route('filament.portal.resources.kasbons.index'), true, true);
        $this->assertTrue($n->afterCommit);
        $this->assertSame('notifications', $n->queue);
        $this->assertSame(3, $n->tries);
        $user = User::factory()->make();
        $this->assertSame(['mail'], $n->via($user));
        $this->assertStringContainsString('/workspace/', $n->toMail($user)->actionUrl);
        $user->email = 'invalid';
        $this->assertSame([], $n->via($user));
    }

    public function test_rolled_back_submission_does_not_enqueue_email(): void
    {
        config(['queue.default' => 'database']);
        $owner = User::factory()->create(['level' => Role::User]);
        $before = DB::table('jobs')->count();
        try {
            DB::transaction(function () use ($owner) {
                $this->loan($owner);
                throw new \RuntimeException('Rollback');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Rollback', $exception->getMessage());
        }
        $this->assertSame($before, DB::table('jobs')->count());
    }
}
