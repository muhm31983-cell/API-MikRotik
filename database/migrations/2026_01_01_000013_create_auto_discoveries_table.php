<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_discoveries', function (Blueprint $table) {
            $table->id();
            $table->string('ip_range'); // 192.168.10.1-192.168.10.254
            $table->enum('status', ['RUNNING', 'COMPLETED', 'FAILED'])->default('RUNNING');
            $table->json('results_json')->nullable();
            $table->integer('discovered_count')->default(0);
            $table->foreignId('run_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_discoveries');
    }
};
