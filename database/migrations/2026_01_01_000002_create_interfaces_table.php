<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interfaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('name');
            $table->string('type')->default('ethernet');
            $table->string('mac_address')->nullable();
            $table->enum('status', ['UP', 'DOWN'])->default('DOWN');
            $table->bigInteger('rx_byte')->default(0);
            $table->bigInteger('tx_byte')->default(0);
            $table->bigInteger('rx_packet')->default(0);
            $table->bigInteger('tx_packet')->default(0);
            $table->bigInteger('rx_error')->default(0);
            $table->bigInteger('tx_error')->default(0);
            $table->string('speed')->nullable();
            $table->string('uptime')->nullable();
            $table->timestamps();

            $table->unique(['device_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interfaces');
    }
};
