<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 60)->unique();
            $table->foreignId('supplier_id')->constrained('users');
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->constrained('services');
            $table->foreignId('origin_region_id')->constrained('regions');
            $table->foreignId('destination_region_id')->constrained('regions');
            $table->string('item_name');
            $table->integer('quantity')->default(1);
            $table->decimal('weight', 8, 2);
            $table->decimal('length', 8, 2)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();
            $table->decimal('volume_weight', 8, 2)->nullable();
            $table->decimal('shipping_cost', 12, 2);
            $table->string('tariff_source', 50)->default('internal');
            $table->string('current_status', 40)->default('menunggu_pickup');
            $table->decimal('priority_score', 5, 2)->nullable()->default(0.00);
            $table->json('priority_breakdown')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('failed_delivery_reason')->nullable();
            $table->text('failed_delivery_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('manifest_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manifest_id')->constrained('manifests')->cascadeOnDelete();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->integer('priority_order')->default(1);
            $table->decimal('weight', 8, 2);
            $table->decimal('volume', 8, 2)->nullable();
            $table->string('verification_status', 30)->default('unverified'); // unverified, verified, rejected
            $table->timestamp('loaded_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('manifest_id')->nullable()->constrained('manifests')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('note')->nullable();
            $table->string('source', 30)->default('system'); // web, mobile, system
            $table->json('metadata')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_status_histories');
        Schema::dropIfExists('manifest_items');
        Schema::dropIfExists('shipments');
    }
};
