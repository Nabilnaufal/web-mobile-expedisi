<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('plate_number', 50)->unique();
            $table->string('vehicle_type', 50); // e.g. CDD, CDE, Fuso, Blind Van
            $table->decimal('max_weight', 10, 2); // in kg
            $table->decimal('max_volume', 10, 2)->nullable(); // in m3
            $table->string('service_zone', 50)->nullable();
            $table->string('status', 30)->default('tersedia'); // tersedia, dalam_perjalanan, perawatan, nonaktif
            $table->foreignId('current_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('manifests', function (Blueprint $table) {
            $table->id();
            $table->string('manifest_number', 60)->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('driver_id')->constrained('users');
            $table->string('destination_zone', 50);
            $table->timestamp('planned_departure_at')->nullable();
            $table->timestamp('actual_departure_at')->nullable();
            $table->string('status', 30)->default('draft'); // draft, siap_berangkat, dalam_perjalanan, selesai, dibatalkan
            $table->string('priority_algorithm', 50)->default('greedy');
            $table->decimal('total_weight', 10, 2)->default(0.00);
            $table->decimal('total_volume', 10, 2)->nullable()->default(0.00);
            $table->integer('package_count')->default(0);
            $table->json('optimization_summary')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manifests');
        Schema::dropIfExists('vehicles');
    }
};
