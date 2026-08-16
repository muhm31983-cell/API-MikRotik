<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->float('cpu_load')->default(0);
            $table->float('memory_usage')->default(0);
            $table->float('disk_usage')->default(0);
            $table->float('temperature')->nullable();
            $table->timestamp('recorded_at')->useCurrent()->index();

            $table->index(['device_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_metrics');
    }
};
