<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('email_approval_links', fn (Blueprint $table) => $table->timestamp('expires_at')->nullable()->change());
    }
    public function down(): void {
        // Keep nullable values to avoid inventing deadlines for existing links.
    }
};
