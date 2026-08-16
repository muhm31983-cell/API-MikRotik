<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mikrotik_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ip');
            $table->integer('port')->default(8728);
            $table->string('username');
            $table->text('encrypted_password');
            $table->boolean('api_ssl')->default(false);
            $table->string('location')->nullable();
            $table->enum('status', ['ONLINE', 'WARNING', 'CRITICAL', 'OFFLINE', 'UNKNOWN'])->default('UNKNOWN');
            $table->float('cpu_load')->default(0);
            $table->float('memory_usage')->default(0);
            $table->float('disk_usage')->default(0);
            $table->float('temperature')->nullable();
            $table->string('uptime')->nullable();
            $table->string('routeros_version')->nullable();
            $table->string('model')->nullable();
            $table->string('board_name')->nullable();
            $table->timestamp('last_seen')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_devices');
    }
};
