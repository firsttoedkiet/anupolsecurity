<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('reference_no', 50)->nullable()->after('document_no');
        });

        // Backfill reference_no for existing records
        $records = \DB::table('purchase_requests')->orderBy('created_at')->get();
        $countByMonth = [];
        foreach ($records as $r) {
            $key = ($r->parent_id ?? 0) . '-' . date('Y-m', strtotime($r->created_at));
            $countByMonth[$key] = ($countByMonth[$key] ?? 0) + 1;
            $month = date('m', strtotime($r->created_at));
            $running = $countByMonth[$key];
            $refNo = 'PRDC-' . $month . '-' . str_pad((string) $running, 4, '0', STR_PAD_LEFT);
            \DB::table('purchase_requests')->where('id', $r->id)->update(['reference_no' => $refNo]);
        }
    }

    public function down()
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn('reference_no');
        });
    }
};
