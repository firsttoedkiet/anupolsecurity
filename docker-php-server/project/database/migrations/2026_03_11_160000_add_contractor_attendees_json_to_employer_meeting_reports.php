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
            $table->json('contractor_attendees')->nullable()->after('employer_attendees');
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $arr = array_filter([
                $r->contractor_attendee_1 ?? null,
                $r->contractor_attendee_2 ?? null,
                $r->contractor_attendee_3 ?? null,
            ]);
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'contractor_attendees' => json_encode(array_values($arr)),
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn(['contractor_attendee_1', 'contractor_attendee_2', 'contractor_attendee_3']);
        });
    }

    public function down()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->string('contractor_attendee_1')->nullable();
            $table->string('contractor_attendee_2')->nullable();
            $table->string('contractor_attendee_3')->nullable();
        });

        $reports = DB::table('employer_meeting_reports')->get();
        foreach ($reports as $r) {
            $arr = json_decode($r->contractor_attendees ?? '[]', true) ?: [];
            DB::table('employer_meeting_reports')->where('id', $r->id)->update([
                'contractor_attendee_1' => $arr[0] ?? null,
                'contractor_attendee_2' => $arr[1] ?? null,
                'contractor_attendee_3' => $arr[2] ?? null,
            ]);
        }

        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn('contractor_attendees');
        });
    }
};
