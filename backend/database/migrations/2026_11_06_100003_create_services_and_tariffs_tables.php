<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('service_type', 50);
            $table->text('description')->nullable();
            $table->string('estimated_days')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('internal_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('origin_region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->foreignId('destination_region_id')->constrained('regions')->cascadeOnDelete();
            $table->string('destination_zone', 50)->nullable();
            $table->decimal('minimum_charge', 12, 2);
            $table->decimal('rate_per_kg', 12, 2)->nullable();
            $table->decimal('rate_per_volume', 12, 2)->nullable();
            $table->decimal('minimum_weight', 8, 2)->nullable()->default(1.00);
            $table->integer('volume_divisor')->nullable()->default(4000);
            $table->decimal('surcharge', 12, 2)->nullable()->default(0.00);
            $table->timestamp('effective_from')->useCurrent();
            $table->timestamp('effective_until')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('rate_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('origin_region_id')->constrained('regions');
            $table->foreignId('destination_region_id')->constrained('regions');
            $table->foreignId('service_id')->constrained('services');
            $table->decimal('weight', 8, 2);
            $table->decimal('length', 8, 2)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();
            $table->decimal('reference_amount', 12, 2)->nullable();
            $table->decimal('internal_amount', 12, 2);
            $table->decimal('final_amount', 12, 2);
            $table->string('provider_source', 50)->default('internal');
            $table->boolean('fallback_used')->default(false);
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_quotes');
        Schema::dropIfExists('internal_tariffs');
        Schema::dropIfExists('services');
    }
};
