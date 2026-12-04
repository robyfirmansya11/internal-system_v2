<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Storage,Notification};
use Illuminate\Http\UploadedFile;
use App\Models\{User,Company,Department,SuratPerintahBayar};
use App\Enums\Role;
class PaymentReceiptTest extends TestCase {
 use RefreshDatabase;
 public function test_paid_requires_finance_membership_and_keeps_private_receipt(): void {
 Storage::fake('private');Notification::fake();
 $owner=User::factory()->create(['level'=>Role::User]);$finance=User::factory()->create(['level'=>Role::User]);$other=User::factory()->create(['level'=>Role::Admin]);
 $dept=Department::create(['nama_department'=>'Finance, Accounting & Tax Department']);$finance->departments()->attach($dept);
 $r=SuratPerintahBayar::create(['user_id'=>$owner->id,'company_id'=>Company::create(['nama'=>'Test','kode'=>'T'])->id,'department_id'=>$dept->id,'tanggal_penagihan'=>today(),'tanggal_jatuhtempo'=>today(),'no_invoice'=>'TEST','jumlah_total'=>1000,'status'=>'Approved']);
 $this->actingAs($other);$this->assertFalse($r->canBeMarkedAsPaid());
 try{$r->markAsPaid(UploadedFile::fake()->create('proof.pdf',10,'application/pdf'));$this->fail('Unauthorized payment accepted');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(403,$e->getStatusCode());}
 $this->actingAs($finance);$this->assertTrue($r->canBeMarkedAsPaid());$r->markAsPaid(UploadedFile::fake()->create('proof.pdf',10,'application/pdf'));
 $this->assertSame('Paid',$r->status);$this->assertSame($finance->id,$r->paid_by);$this->assertNotNull($r->paid_at);Storage::disk('private')->assertExists($r->payment_receipt);
 $this->assertSame(1,$r->approvalHistories()->where('action','Paid')->count());
 try{$r->markAsPaid(UploadedFile::fake()->create('second.pdf',10,'application/pdf'));$this->fail('Duplicate payment accepted');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
 $this->actingAs($owner)->get(route('spb.payment-receipt',$r))->assertOk();
 $stranger=User::factory()->create(['level'=>Role::User]);$this->actingAs($stranger)->get(route('spb.payment-receipt',$r))->assertForbidden();
 }
}
