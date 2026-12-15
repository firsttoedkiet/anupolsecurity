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
        if (! Schema::hasColumn('contracts', 'attachments')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->json('attachments')->nullable()->after('contract');
            });
        }

        if (Schema::hasColumn('contracts', 'attachment')) {
            $rows = DB::table('contracts')
                ->select('id', 'attachment')
                ->whereNotNull('attachment')
                ->where('attachment', '!=', '')
                ->get();

            foreach ($rows as $row) {
                DB::table('contracts')->where('id', $row->id)->update([
                    'attachments' => json_encode([(string) $row->attachment]),
                ]);
            }

            Schema::table('contracts', function (Blueprint $table) {
                $table->dropColumn('attachment');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('contracts', 'attachment')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->string('attachment')->nullable()->after('contract');
            });
        }

        if (Schema::hasColumn('contracts', 'attachments')) {
            $rows = DB::table('contracts')
                ->select('id', 'attachments')
                ->whereNotNull('attachments')
                ->get();

            foreach ($rows as $row) {
                $arr = json_decode((string) $row->attachments, true);
                $first = is_array($arr) && count($arr) > 0 ? (string) $arr[0] : null;
                DB::table('contracts')->where('id', $row->id)->update([
                    'attachment' => $first,
                ]);
            }

            Schema::table('contracts', function (Blueprint $table) {
                $table->dropColumn('attachments');
            });
        }
    }
};
