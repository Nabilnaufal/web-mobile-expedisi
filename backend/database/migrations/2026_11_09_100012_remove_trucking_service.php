<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $trk = DB::table('services')->where('code', 'TRK')->first();
        $reg = DB::table('services')->where('code', 'REG')->first();

        if ($trk) {
            if ($reg) {
                DB::table('shipments')->where('service_id', $trk->id)->update(['service_id' => $reg->id]);
                if (Schema::hasTable('rate_quotes')) {
                    DB::table('rate_quotes')->where('service_id', $trk->id)->update(['service_id' => $reg->id]);
                }
            }
            DB::table('internal_tariffs')->where('service_id', $trk->id)->delete();
            DB::table('services')->where('id', $trk->id)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-adding Trucking is intentionally omitted as per requirement.
    }
};
