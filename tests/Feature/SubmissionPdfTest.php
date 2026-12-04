<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Department;
use App\Models\EmployeeProfile;
use App\Models\Keterlambatan;
use App\Models\Lembur;
use App\Models\User;
use App\Services\SubmissionPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SubmissionPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_submission_has_a_record_specific_pdf_route(): void
    {
        $classes = array_column(\App\Services\ApprovalDashboardService::modules(), 'model');
        $classes[] = \App\Models\MealClaim::class;
        foreach ($classes as $class) {
            $record = new $class;
            $record->id = 42;
            $url = app(SubmissionPdfService::class)->url($record);
            $this->assertNotNull($url);
            $this->assertStringContainsString('/42', $url);
            $this->assertStringNotContainsString('/report/', $url);
        }
    }

    public function test_individual_pdfs_allow_owner_and_supervisor_but_deny_other_staff(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['level' => Role::User]);
        $manager = User::factory()->create(['level' => Role::Superuser, 'jabatan' => 'Manager']);
        $other = User::factory()->create(['level' => Role::User]);
        EmployeeProfile::create(['user_id' => $owner->id, 'atasan_id' => $manager->id]);
        $department = Department::create(['nama_department' => 'Operations']);
        $late = Keterlambatan::create(['user_id' => $owner->id, 'department_id' => $department->id, 'tanggal' => today(), 'jam_masuk' => '09:00', 'alasan' => 'Test reason', 'status' => 'Pending Approval', 'approval_level' => 1]);
        $overtime = Lembur::create(['user_id' => $owner->id, 'department_id' => $department->id, 'bulan_lembur' => now()->format('F Y'), 'tanggal_lembur' => today(), 'mulai_kerja' => '08:00', 'selesai_kerja' => '17:00', 'mulai_lembur' => '17:00', 'selesai_lembur' => '20:00', 'uang_makan' => 0, 'uraian_pekerjaan' => 'Test work', 'jumlah_jam_lembur' => 3, 'status' => 'Pending Approval', 'approval_level' => 1]);
        $history = $late->approvalHistories()->create(['user_id' => $manager->id, 'action' => 'Checked', 'status_before' => 'Pending Approval', 'status_after' => 'Pending Approval', 'approval_level' => 1]);
        $originalName = $manager->name;
        $manager->update(['name' => 'Changed name', 'jabatan' => 'Changed position']);
        $history->refresh();
        $this->assertSame($originalName, $history->actor_name);
        $this->assertSame('Manager', $history->actor_position);
        $verification = route('documents.verify', ['type' => 'keterlambatan', 'id' => $late->id]);
        $this->get($verification)->assertRedirect(route('portal.login'));
        $this->actingAs($other)->get($verification)->assertForbidden();
        $this->actingAs($owner)->get($verification)->assertOk()->assertSee($originalName)->assertSee('Reviewed by')->assertSee('Pending Approval');
        $this->actingAs($manager)->get($verification)->assertOk();
        $this->get(route('documents.verify', ['type' => 'user', 'id' => $owner->id]))->assertNotFound();
        foreach ([$late, $overtime] as $record) {
            $url = app(SubmissionPdfService::class)->url($record);
            auth()->logout();
            $this->get($url)->assertRedirect(route('portal.login'));
            $this->assertSame($url, session('url.intended'));
            $this->actingAs($other)->get($url)->assertForbidden();
            foreach ([$owner, $manager] as $viewer) {
                $response = $this->actingAs($viewer)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
                $this->assertStringStartsWith('%PDF-', $response->getContent());
            }
        }
    }
}
