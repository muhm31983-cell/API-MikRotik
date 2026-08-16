<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internet_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('target_host'); // 1.1.1.1, 8.8.8.8, gateway
            $table->float('ping_ms')->default(0);
            $table->float('packet_loss_pct')->default(0);
            $table->enum('status', ['ONLINE', 'WARNING', 'CRITICAL', 'OFFLINE'])->default('ONLINE');
            $table->timestamp('recorded_at')->useCurrent()->index();

            $table->index(['device_id', 'target_host', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internet_monitors');
    }
};
