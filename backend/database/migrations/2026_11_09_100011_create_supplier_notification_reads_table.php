<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('supplier_notification_reads')) {
            Schema::create('supplier_notification_reads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('shipment_status_history_id')->constrained('shipment_status_histories')->cascadeOnDelete();
                $table->timestamp('read_at')->useCurrent();
            });
        }

        Schema::table('supplier_notification_reads', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'shipment_status_history_id'],
                'supplier_notification_reads_user_history_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_notification_reads');
    }
};
