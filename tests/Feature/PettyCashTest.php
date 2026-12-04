<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\PettyCashAccount;
use App\Models\User;
use App\Services\PettyCashService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PettyCashTest extends TestCase
{
    use RefreshDatabase;

    public function test_ledger_deducts_once_and_rejects_overspending(): void
    {
        $owner = User::factory()->create(['level' => Role::User]);
        $admin = User::factory()->create(['level' => Role::Admin]);
        $s = app(PettyCashService::class);
        $base = ['user_id' => $owner->id, 'date' => today()->toDateString(), 'category' => 'Other', 'description' => 'Test', 'receipt_note' => 'No receipt'];
        $s->post($admin, $base + ['type' => 'funding', 'amount' => 100000, 'request_key' => (string) Str::uuid()]);
        $data = $base + ['type' => 'expense', 'amount' => 25000, 'request_key' => (string) Str::uuid()];
        $entry = $s->post($owner, $data);
        $this->assertSame($entry->id, $s->post($owner, $data)->id);
        $this->assertSame(75000, (int) PettyCashAccount::first()->balance);
        $this->actingAs($owner)->get(route('filament.portal.pages.petty-cash'))->assertOk()->assertSee('Petty Cash');
        $this->post(route('petty-cash.store'), $base + ['type' => 'funding', 'amount' => 1, 'request_key' => (string) Str::uuid()])->assertForbidden();
        $this->post(route('petty-cash.store'), $base + ['type' => 'expense', 'amount' => 80000, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('amount');
        $this->assertSame(75000, (int) PettyCashAccount::first()->balance);
        $other = User::factory()->create(['level' => Role::User]);
        $this->actingAs($other)->get(route('petty-cash.receipt', $entry))->assertForbidden();
        $this->get(route('petty-cash.export', ['user_id' => $owner->id]))->assertForbidden();
        $this->actingAs($owner)->get(route('petty-cash.export', ['user_id' => $owner->id]))->assertOk();
    }

    public function test_receipts_are_private_and_required_or_explained(): void
    {
        \Illuminate\Support\Facades\Storage::fake('private');
        $owner = User::factory()->create(['level' => Role::User]);
        $admin = User::factory()->create(['level' => Role::Admin]);
        $base = ['user_id' => $owner->id, 'date' => today()->toDateString(), 'category' => 'Meals', 'description' => 'Lunch'];
        app(PettyCashService::class)->post($admin, $base + ['type' => 'funding', 'amount' => 100000, 'request_key' => (string) Str::uuid()]);
        $this->actingAs($owner)->post(route('petty-cash.store'), $base + ['type' => 'expense', 'amount' => 10000, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('receipt_note');
        $this->post(route('petty-cash.store'), $base + ['type' => 'expense', 'amount' => 10000, 'request_key' => (string) Str::uuid(), 'receipt' => \Illuminate\Http\UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertRedirect();
        $entry = \App\Models\PettyCashEntry::where('type', 'expense')->firstOrFail();
        \Illuminate\Support\Facades\Storage::disk('private')->assertExists($entry->receipt);
        $this->get(route('petty-cash.receipt', $entry))->assertOk();
        $this->assertSame(90000,(int) PettyCashAccount::first()->balance);
    }
}
