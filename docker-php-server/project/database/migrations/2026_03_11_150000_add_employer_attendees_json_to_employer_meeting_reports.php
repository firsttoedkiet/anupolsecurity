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
            $table->json('employer_attendees')->nullable()->after('meeting_time');
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $arr = array_filter([$r->employer_attendee_1 ?? null, $r->employer_attendee_2 ?? null]);
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'employer_attendees' => json_encode(array_values($arr)),
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn(['employer_attendee_1', 'employer_attendee_2']);
        });
    }

    public function down()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->string('employer_attendee_1')->nullable()->after('meeting_time');
            $table->string('employer_attendee_2')->nullable()->after('employer_attendee_1');
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $arr = json_decode($r->employer_attendees ?? '[]', true) ?: [];
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'employer_attendee_1' => $arr[0] ?? null,
                'employer_attendee_2' => $arr[1] ?? null,
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn('employer_attendees');
        });
    }
};
