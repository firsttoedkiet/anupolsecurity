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
            $table->text('contractor_requests')->nullable()->after('contractor_attendees');
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $parts = array_filter([
                $r->contractor_request_1 ?? null,
                $r->contractor_request_2 ?? null,
                $r->contractor_request_3 ?? null,
            ]);
            $merged = implode("\n", $parts);
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'contractor_requests' => $merged ?: null,
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn(['contractor_request_1', 'contractor_request_2', 'contractor_request_3']);
        });
    }

    public function down()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->text('contractor_request_1')->nullable();
            $table->text('contractor_request_2')->nullable();
            $table->text('contractor_request_3')->nullable();
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $lines = preg_split('/\r\n|\r|\n/', $r->contractor_requests ?? '', 3);
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'contractor_request_1' => $lines[0] ?? null,
                'contractor_request_2' => $lines[1] ?? null,
                'contractor_request_3' => $lines[2] ?? null,
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn('contractor_requests');
        });
    }
};
