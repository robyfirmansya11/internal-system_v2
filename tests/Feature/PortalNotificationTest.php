<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use App\Notifications\SubmissionInboxNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
class PortalNotificationTest extends TestCase
{
 use RefreshDatabase;
 public function test_notifications_are_private_and_read_actions_are_scoped(): void {
  $owner=User::factory()->create();$other=User::factory()->create();
  $owner->notify(new SubmissionInboxNotification(['title'=>'Loan Note #1','requester'=>'Example','message'=>'Request submitted','status'=>'Pending Approval','url'=>route('portal.dashboard')]));
  $n=$owner->notifications()->firstOrFail();
  $this->get(route('portal.notifications.index'))->assertRedirect(route('portal.login'));
  $this->actingAs($other)->get(route('portal.notifications.index'))->assertOk()->assertDontSee('Loan Note #1');
  $this->post(route('portal.notifications.read',$n->id))->assertNotFound();
  $this->actingAs($owner)->get(route('portal.notifications.index'))->assertOk()->assertSee('Loan Note #1');
  $this->post(route('portal.notifications.read',$n->id))->assertRedirect(route('portal.dashboard'));
  $this->assertNotNull($n->fresh()->read_at);
 }
}
