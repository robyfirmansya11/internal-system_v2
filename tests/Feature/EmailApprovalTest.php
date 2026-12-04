<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\{Company, Department, EmployeeProfile, Kasbon, User, EmailApprovalLink};
use App\Services\EmailApprovalService;
use App\Notifications\SubmissionEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        Notification::fake();
        $owner = User::factory()->create(['level'=>Role::User, 'jabatan'=>'Staff']);
        $manager = User::factory()->create(['level'=>Role::Superuser, 'jabatan'=>'Manager']);
        $finance = User::factory()->create(['level'=>Role::Admin, 'jabatan'=>'Finance Manager']);
        EmployeeProfile::create(['user_id'=>$owner->id,'atasan_id'=>$manager->id]);
        $record = Kasbon::create(['user_id'=>$owner->id,'company_id'=>Company::create(['nama'=>'Example','kode'=>'EX'])->id,'department_id'=>Department::create(['nama_department'=>'Operations'])->id,'tanggal'=>today(),'keterangan'=>'Testing','jumlah_dana'=>1000,'terbilang'=>'One thousand','informasi_transfer'=>'Test','status'=>'Pending Approval','approval_level'=>1]);
        $links = app(EmailApprovalService::class)->issue($record, $manager);
        return [$owner, $manager, $finance, $record, $links];
    }

    public function test_get_requires_login_and_never_approves_then_post_advances_once(): void
    {
        [$owner,$manager,$finance,$record,$links] = $this->fixture();
        $this->get($links['approve'])->assertRedirect(route('portal.login'));
        $this->assertSame($links['approve'], session('url.intended'));
        $this->actingAs($manager)->get($links['approve'])->assertOk()->assertSee('Confirm approval');
        $this->assertSame(1, $record->fresh()->approval_level);
        $this->get($links['view'])->assertOk()->assertSee('Testing');
        $this->post($links['approve'], ['confirmed'=>1])->assertRedirect(route('portal.dashboard'));
        $this->assertSame(2, $record->fresh()->approval_level);
        $this->assertSame(1, $record->approvalHistories()->count());
        $this->post($links['approve'], ['confirmed'=>1])->assertStatus(409);
        $this->get($links['reject'])->assertStatus(409);
        // The next approver's newly issued link must remain valid.
        $notification = Notification::sent($finance, SubmissionEmailNotification::class)->last();
        $this->actingAs($finance)->get($notification->approvalLinks['approve'])->assertOk();
        $this->post($notification->approvalLinks['approve'], ['confirmed'=>1])->assertRedirect(route('portal.dashboard'));
        $this->assertSame('Approved', $record->fresh()->status);
    }

    public function test_detail_page_offers_signed_decisions_without_extending_expiry(): void
    {
        [$owner,$manager,$finance,$record,$links] = $this->fixture();
        $this->travel(2)->hours();
        $response = $this->actingAs($manager)->withSession(['locale'=>'id'])->get($links['view'])->assertOk()
            ->assertSee('lang="en"', false)->assertSee('View / Print PDF')->assertSee(route('kasbon.pdf', $record->id), false)->assertSee('Your decision')->assertDontSee('Keputusan Anda')->assertSessionHas('locale', 'id')
            ->assertSee('Approve request')->assertSee('Reject request')->assertSee('Workflow history');
        $decisions = $response->viewData('decisionUrls');
        parse_str(parse_url($links['view'], PHP_URL_QUERY), $original);
        foreach ($decisions as $url) {
            parse_str(parse_url($url, PHP_URL_QUERY), $query);
            $this->assertArrayNotHasKey('expires', $original);
            $this->assertArrayNotHasKey('expires', $query);
            $this->get($url)->assertOk();
        }
        $this->assertSame(1, $record->fresh()->approval_level);
        $this->post($decisions['reject'], ['confirmed'=>1,'note'=>'Needs correction'])->assertRedirect(route('portal.dashboard'));
        $this->assertSame('Rejected', $record->fresh()->status);
        $this->post($decisions['approve'], ['confirmed'=>1])->assertStatus(409);
    }

    public function test_leave_deadline_is_24_hours_from_submission_across_channels(): void
    {
        [$owner, $manager, $finance] = $this->fixture();
        $leave = \App\Models\FormCuti::create([
            'user_id' => $owner->id, 'department_id' => Department::first()->id,
            'tahun' => now()->year, 'tanggal_mulai' => today(), 'tanggal_selesai' => today(),
            'jumlah_hari' => 1, 'jenis_cuti' => 'Tahunan', 'alasan' => 'Test',
            'status' => 'Pending Approval', 'approval_level' => 2,
        ]);
        $deadline = $leave->created_at->copy()->addHours(24)->timestamp;
        $this->travel(23)->hours();
        $links = app(EmailApprovalService::class)->issue($leave, $finance);
        parse_str(parse_url($links['approve'], PHP_URL_QUERY), $query);
        $this->assertSame($deadline, (int) $query['expires']);
        $this->actingAs($finance)->get($links['approve'])->assertOk();
        $mail = Notification::sent($finance, SubmissionEmailNotification::class)->last()->toMail($finance);
        $this->assertStringContainsString('within 24 hours of submission', (string) $mail->render());
        $this->travel(2)->hours();
        $this->post($links['approve'], ['confirmed'=>1])->assertForbidden();
        $this->assertFalse($leave->canBeApprovedBy($finance));
        $this->assertFalse($leave->approveByFinanceManager($finance));
        $this->assertSame('Pending Approval', $leave->fresh()->status);
    }

    public function test_previously_emailed_tailadmin_signed_link_remains_valid(): void
    {
        [$owner, $manager, $finance, $record, $links] = $this->fixture();
        $token = basename(parse_url($links['view'], PHP_URL_PATH));
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            if ($route->uri() === 'tailadmin/email-approval/{token}') $route->name('test.legacy-email');
        }
        \Illuminate\Support\Facades\Route::getRoutes()->refreshNameLookups();
        $legacy = \Illuminate\Support\Facades\URL::signedRoute('test.legacy-email', ['token' => $token, 'action' => 'view']);
        $this->actingAs($manager)->get($legacy)->assertOk()->assertSee('View / Print PDF');
    }

    public function test_wrong_account_tampering_expiry_and_revoked_permission_are_rejected(): void
    {
        [$owner,$manager,$finance,$record,$links] = $this->fixture();
        $this->actingAs($owner)->get($links['approve'])->assertForbidden();
        $this->post($links['approve'], ['confirmed'=>1])->assertForbidden();
        $this->actingAs($manager)->get(str_replace('action=approve','action=reject',$links['approve']))->assertForbidden();
        $manager->update(['level'=>Role::User]);
        $this->get($links['approve'])->assertForbidden();
        $manager->update(['level'=>Role::Superuser]);
        $this->travel(25)->hours();
        $this->get($links['approve'])->assertOk();
        $this->assertSame(1, $record->fresh()->approval_level);
    }

    public function test_rejection_requires_reason_and_confirmation_and_records_history(): void
    {
        [$owner,$manager,$finance,$record,$links] = $this->fixture();
        $this->actingAs($manager)->post($links['reject'], ['confirmed'=>1])->assertSessionHasErrors('note');
        $this->post($links['reject'], ['note'=>'Please correct'])->assertSessionHasErrors('confirmed');
        $this->post($links['reject'], ['confirmed'=>1,'note'=>'Please correct'])->assertRedirect(route('portal.dashboard'));
        $this->assertSame('Rejected', $record->fresh()->status);
        $this->assertDatabaseHas('approval_histories', ['approvable_id'=>$record->id,'action'=>'Rejected','note'=>'Please correct']);
        Notification::assertSentTo($owner, SubmissionEmailNotification::class, fn ($n) => $n->status==='Rejected');
    }

    public function test_workflow_change_elsewhere_invalidates_links_and_email_renders_all_buttons(): void
    {
        [$owner,$manager,$finance,$record,$links] = $this->fixture();
        $notification = Notification::sent($manager, SubmissionEmailNotification::class)->first();
        $html = (string) $notification->toMail($manager)->render();
        $this->assertStringContainsString('Approve', $html);
        $this->assertStringNotContainsString('24 hours', $html);
        $this->assertStringNotContainsString('Tautan berlaku', $html);
        $this->assertStringContainsString('Hello ', $html);
        $this->assertStringContainsString('cid:insys-logo@internal-system', $html);
        $this->assertStringNotContainsString('notification-logo-v2.1.png', $html);
        $message = new \Symfony\Component\Mime\Email;
        foreach ($notification->toMail($manager)->callbacks as $callback) $callback($message);
        $this->assertSame('insys-logo@internal-system', $message->getAttachments()[0]->getContentId());
        $this->assertStringContainsString('Reject', $html);
        $this->assertStringContainsString('View request details', $html);
        $record->update(['status'=>'Cancelled','approval_level'=>-2]);
        $this->actingAs($manager)->post($links['approve'],['confirmed'=>1])->assertStatus(409);
        $this->assertSame('Cancelled',$record->fresh()->status);
    }
}
