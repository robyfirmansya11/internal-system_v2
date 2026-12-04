<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_histories', function (Blueprint $table) {
            $table->string('actor_name')->nullable();
            $table->string('actor_position')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('approval_histories', fn (Blueprint $table) => $table->dropColumn(['actor_name', 'actor_position']));
    }
};
