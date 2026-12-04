<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use App\Filament\Widgets\AttendanceTodayWidget;
use App\Filament\Widgets\AttendanceChartWidget;
use App\Filament\Widgets\AbsentTodayWidget;
use App\Services\ApprovalDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PortalDashboardParityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hr_dashboard_uses_the_same_attendance_and_approval_data_as_filament(): void
    {
        $this->travelTo(now()->setDate(2031, 6, 10)->setTime(10, 0));
        $hr = User::factory()->create(['level' => Role::Admin, 'jabatan' => 'HRD']);
        $present = User::factory()->create();
        $late = User::factory()->create();
        Attendance::create(['user_id' => $present->id, 'date' => today(), 'clock_in' => today()->setTime(8, 0), 'status' => 'present']);
        Attendance::create(['user_id' => $late->id, 'date' => today(), 'clock_in' => today()->setTime(9, 0), 'status' => 'late']);
        Attendance::create(['user_id' => $hr->id, 'date' => today()->subDay(), 'clock_in' => today()->subDay()->setTime(8, 0), 'status' => 'present']);
        $response = $this->actingAs($hr)->get('/')->assertOk();
        $data = $response->viewData('dashboard');
        $this->assertSame(1, $data['attendance']['presentToday']);
        $this->assertSame(1, $data['attendance']['lateToday']);
        $this->assertSame(2, $data['attendance']['checkedInToday']);
        $this->assertSame(User::count() - 2, $data['attendance']['pendingCheckIn']);
        $stats = (new \ReflectionMethod(AttendanceTodayWidget::class, 'getStats'))->invoke(app(AttendanceTodayWidget::class));
        $this->assertEquals(array_map(fn ($key) => $data['attendance'][$key], ['presentToday', 'lateToday', 'pendingCheckIn', 'checkedInToday']), array_map(fn ($stat) => $stat->getValue(), $stats));
        $this->assertEquals((new \ReflectionMethod(AttendanceChartWidget::class, 'getData'))->invoke(app(AttendanceChartWidget::class)), $data['attendanceChart']);
        $this->assertEquals(app(AbsentTodayWidget::class)->getAbsentUsers()->modelKeys(), $data['absentUsers']->modelKeys());
        $this->assertContains($hr->id, $data['absentUsers']->modelKeys());
        $this->assertNotContains($present->id, $data['absentUsers']->modelKeys());
        $this->assertEquals(ApprovalDashboardService::pendingCounts($hr)->pluck('count'), $data['approvalCounts']->pluck('count'));
        foreach ($data['approvalCounts']->concat($data['quickActions']) as $item) {
            $this->assertStringContainsString('/workspace/', $item['url']);
        }
    }

    public function test_staff_pending_totals_and_approver_inbox_match_actual_statuses(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $manager = User::factory()->create(['level'=>Role::Superuser, 'jabatan'=>'Manager']);
        $owner = User::factory()->create(['level'=>Role::User, 'jabatan'=>'Staff']);
        $other = User::factory()->create(['level'=>Role::User, 'jabatan'=>'Staff']);
        \App\Models\EmployeeProfile::create(['user_id'=>$owner->id,'atasan_id'=>$manager->id]);
        $department = \App\Models\Department::create(['nama_department'=>'Operations']);
        foreach ([[$owner,'Pending Approval'],[$owner,'Approved'],[$owner,'Cancelled'],[$other,'Pending Approval']] as [$employee,$status]) {
            \App\Models\Keterlambatan::create(['user_id'=>$employee->id,'department_id'=>$department->id,'tanggal'=>today(),'jam_masuk'=>'09:00:00','alasan'=>'Parity test','status'=>$status,'approval_level'=>$status==='Pending Approval'?1:3]);
        }
        $response = $this->actingAs($owner)->get('/')->assertOk();
        $this->assertSame(1, $response->viewData('stats')['Menunggu persetujuan']);
        $data = $response->viewData('dashboard');
        $this->assertTrue($data['personalApprovals']);
        $this->assertSame(1, $data['approvalCounts']->firstWhere('model', \App\Models\Keterlambatan::class)['count']);
        $this->assertCount(1, $data['pendingApprovals']);
        $response = $this->actingAs($manager)->get('/')->assertOk();
        $data = $response->viewData('dashboard');
        $this->assertFalse($data['personalApprovals']);
        $this->assertSame(1, $data['approvalCounts']->firstWhere('model', \App\Models\Keterlambatan::class)['count']);
        $this->assertCount(1, $data['pendingApprovals']);
    }

    public function test_attendance_visibility_matches_filament_for_every_role(): void
    {
        foreach ([[Role::User, 'Staff', false], [Role::Superuser, 'Manager', false], [Role::Admin, 'Finance', false], [Role::Admin, 'HRD', true], [Role::Superadmin, 'IT', true]] as [$role, $position, $visible]) {
            auth()->logout();
            $user = User::factory()->create(['level' => $role, 'jabatan' => $position]);
            $response = $this->actingAs($user)->get('/')->assertOk();
            $this->assertSame($visible, AttendanceTodayWidget::canView());
            $this->assertSame($visible, $response->viewData('dashboard')['attendance'] !== null);
            if (! $visible) {
                $this->assertCount(0, $response->viewData('dashboard')['absentUsers']);
                $response->assertDontSee('data-attendance=', false);
            }
        }
    }
}
