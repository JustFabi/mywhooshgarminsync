<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('cycling_device_id')
                ->nullable()
                ->after('selected_device_id')
                ->constrained('devices')
                ->nullOnDelete();
            $table->foreignId('running_device_id')
                ->nullable()
                ->after('cycling_device_id')
                ->constrained('devices')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cycling_device_id');
            $table->dropConstrainedForeignId('running_device_id');
        });
    }
};
