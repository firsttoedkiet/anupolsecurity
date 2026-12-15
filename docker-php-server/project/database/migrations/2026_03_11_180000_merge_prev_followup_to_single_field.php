<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->text('prev_followup')->nullable()->after('prev_followup_year');
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $parts = array_filter([
                $r->prev_followup_1 ?? null,
                $r->prev_followup_2 ?? null,
                $r->prev_followup_3 ?? null,
            ]);
            $merged = implode("\n", $parts);
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'prev_followup' => $merged ?: null,
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn(['prev_followup_1', 'prev_followup_2', 'prev_followup_3']);
        });
    }

    public function down()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->text('prev_followup_1')->nullable();
            $table->text('prev_followup_2')->nullable();
            $table->text('prev_followup_3')->nullable();
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $lines = preg_split('/\r\n|\r|\n/', $r->prev_followup ?? '', 3);
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'prev_followup_1' => $lines[0] ?? null,
                'prev_followup_2' => $lines[1] ?? null,
                'prev_followup_3' => $lines[2] ?? null,
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn('prev_followup');
        });
    }
};
