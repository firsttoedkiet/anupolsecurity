<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $anchor = Schema::hasColumn('leaves', 'signatory_signature')
            ? 'signatory_signature'
            : 'signed_attachment';

        Schema::table('leaves', function (Blueprint $table) use ($anchor) {
            $table->string('sign_applicant', 500)->nullable()->after($anchor);
            $table->string('sign_inspector_line', 500)->nullable()->after('sign_applicant');
            $table->string('sign_approver_level1', 500)->nullable()->after('sign_inspector_line');
            $table->string('sign_approver_level2', 500)->nullable()->after('sign_approver_level1');
            $table->string('sign_approver_level3', 500)->nullable()->after('sign_approver_level2');
            $table->string('sign_approver_level4', 500)->nullable()->after('sign_approver_level3');
        });

        if (Schema::hasColumn('leaves', 'signatory_signature')) {
            $rows = DB::table('leaves')
                ->whereNotNull('signatory_signature')
                ->where('signatory_signature', '!=', '')
                ->orderBy('id')
                ->get(['id', 'signatory_signature']);
            foreach ($rows as $row) {
                DB::table('leaves')->where('id', $row->id)->update([
                    'sign_approver_level1' => $row->signatory_signature,
                ]);
            }

            Schema::table('leaves', function (Blueprint $table) {
                $table->dropColumn('signatory_signature');
            });
        }
    }

    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });

        $rows = DB::table('leaves')
            ->whereNotNull('sign_approver_level1')
            ->where('sign_approver_level1', '!=', '')
            ->orderBy('id')
            ->get(['id', 'sign_approver_level1']);
        foreach ($rows as $row) {
            DB::table('leaves')->where('id', $row->id)->update([
                'signatory_signature' => $row->sign_approver_level1,
            ]);
        }

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn([
                'sign_applicant',
                'sign_inspector_line',
                'sign_approver_level1',
                'sign_approver_level2',
                'sign_approver_level3',
                'sign_approver_level4',
            ]);
        });
    }
};
