<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuration_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('filename');
            $table->enum('backup_type', ['rsc_export', 'binary_backup'])->default('rsc_export');
            $table->string('file_path');
            $table->bigInteger('file_size')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuration_backups');
    }
};
