<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->text('pickup_address')->nullable()->after('destination_region_id');
            $table->decimal('pickup_latitude', 10, 7)->nullable()->after('pickup_address');
            $table->decimal('pickup_longitude', 10, 7)->nullable()->after('pickup_latitude');
            $table->decimal('pickup_distance_km', 7, 2)->nullable()->after('pickup_longitude');
            $table->text('delivery_address')->nullable()->after('pickup_distance_km');
            $table->decimal('delivery_latitude', 10, 7)->nullable()->after('delivery_address');
            $table->decimal('delivery_longitude', 10, 7)->nullable()->after('delivery_latitude');
            $table->string('recipient_name')->nullable()->after('delivery_longitude');
            $table->string('recipient_phone', 30)->nullable()->after('recipient_name');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'pickup_address', 'pickup_latitude', 'pickup_longitude', 'pickup_distance_km',
                'delivery_address', 'delivery_latitude', 'delivery_longitude',
                'recipient_name', 'recipient_phone',
            ]);
        });
    }
};
