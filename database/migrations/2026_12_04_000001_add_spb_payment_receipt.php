<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('surat_perintah_bayars',fn(Blueprint $t)=>$t->string('payment_receipt')->nullable());}
 public function down(): void {Schema::table('surat_perintah_bayars',fn(Blueprint $t)=>$t->dropColumn('payment_receipt'));}
};
