<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { if(!Schema::hasColumn('mywhoosh_accounts','device_id')) Schema::table('mywhoosh_accounts',fn(Blueprint $t)=>$t->string('device_id')->nullable()); }
 public function down(): void { if(Schema::hasColumn('mywhoosh_accounts','device_id')) Schema::table('mywhoosh_accounts',fn(Blueprint $t)=>$t->dropColumn('device_id')); }
};
