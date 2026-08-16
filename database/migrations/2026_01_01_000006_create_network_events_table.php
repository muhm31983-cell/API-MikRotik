<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('event_type'); // interface_down, cpu_overload, packet_loss, login_failed
            $table->enum('severity', ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])->default('MEDIUM');
            $table->text('description');
            $table->text('possible_cause')->nullable();
            $table->text('recommended_action')->nullable();
            $table->timestamp('recorded_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_events');
    }
};
