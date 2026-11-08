<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['item_description', 'declared_value'],
            fn (string $column) => Schema::hasColumn('shipments', $column)
        ));

        if ($columns) {
            Schema::table('shipments', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'item_description')) {
                $table->text('item_description')->nullable();
            }
            if (!Schema::hasColumn('shipments', 'declared_value')) {
                $table->decimal('declared_value', 14, 2)->nullable();
            }
        });
    }
};
