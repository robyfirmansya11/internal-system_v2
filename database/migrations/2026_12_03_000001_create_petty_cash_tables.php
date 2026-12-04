<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petty_cash_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('balance')->default(0);
            $t->timestamps();
        });
        Schema::create('petty_cash_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('account_id')->constrained('petty_cash_accounts')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->uuid('request_key')->unique();
            $t->string('type', 20);
            $t->date('date');
            $t->string('description', 500);
            $t->string('category', 100);
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('balance_after');
            $t->string('receipt')->nullable();
            $t->string('receipt_note', 500)->nullable();
            $t->timestamps();
            $t->index(['account_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petty_cash_entries');
        Schema::dropIfExists('petty_cash_accounts');
    }
};
