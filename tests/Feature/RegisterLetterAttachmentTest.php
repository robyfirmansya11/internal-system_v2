<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\{Company, Department, RegisterSurat, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegisterLetterAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachment_streams_through_authenticated_route_and_preview_uses_it(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['level'=>Role::User]);
        $letter = RegisterSurat::create([
            'user_id'=>$user->id,
            'company_id'=>Company::create(['nama'=>'Example','kode'=>'EX'])->id,
            'department_id'=>Department::create(['nama_department'=>'Operations'])->id,
            'no_surat'=>'001/TEST/2026','tanggal_surat'=>today(),'ditujukan'=>'Example recipient',
            'lampiran_surat'=>'register-surat/example.pdf',
        ]);
        Storage::disk('public')->put($letter->lampiran_surat, "%PDF-1.4\nExample test PDF");
        $url = route('private.register-letter-attachment', $letter);
        $this->get($url)->assertRedirect(route('portal.login'));
        $this->actingAs($user)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->view('filament.modals.preview-lampiran', ['record'=>$letter])->assertSee($url, false)->assertDontSee('/storage/register-surat/', false);

        $other = User::factory()->create(['level'=>Role::User]);
        // Register letters are shared with all panel users, matching the resource listing.
        $this->actingAs($other)->get($url)->assertOk();
        $blocked = User::factory()->make(['level'=>null]);
        $this->actingAs($blocked)->get($url)->assertForbidden();
        $this->actingAs($user);
        $letter->update(['lampiran_surat'=>'register-surat/missing.pdf']);
        $this->get($url)->assertNotFound();
        $letter->update(['lampiran_surat'=>'register-surat/../outside.pdf']);
        $this->get($url)->assertNotFound();
        $letter->update(['lampiran_surat'=>'register-surat/example.html']);
        Storage::disk('public')->put($letter->lampiran_surat, '<html><script>alert(1)</script></html>');
        $response = $this->get($url)->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
    }
}
