<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traffic_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('interface_name');
            $table->bigInteger('rx_bps')->default(0);
            $table->bigInteger('tx_bps')->default(0);
            $table->timestamp('recorded_at')->useCurrent()->index();

            $table->index(['device_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_logs');
    }
};
