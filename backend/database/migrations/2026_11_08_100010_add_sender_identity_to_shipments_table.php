<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('sender_name')->nullable()->after('supplier_id');
            $table->string('sender_phone', 30)->nullable()->after('sender_name');
        });

        DB::statement('UPDATE shipments INNER JOIN users ON users.id = shipments.supplier_id SET shipments.sender_name = COALESCE(shipments.sender_name, users.name), shipments.sender_phone = COALESCE(shipments.sender_phone, users.phone)');
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['sender_name', 'sender_phone']);
        });
    }
};
