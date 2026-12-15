<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnel_requests', function (Blueprint $table) {
            $table->json('purposes')->nullable()->after('required_date');
            $table->json('qualifications')->nullable()->after('purposes');
            $table->json('responsibilities')->nullable()->after('qualifications');
        });

        foreach (DB::table('personnel_requests')->orderBy('id')->cursor() as $row) {
            $purposes = [];
            foreach (['purpose_1', 'purpose_2'] as $col) {
                $v = $row->{$col} ?? null;
                if ($v !== null && $v !== '') {
                    $purposes[] = $v;
                }
            }

            $qualifications = [];
            foreach (['qualification_1', 'qualification_2', 'qualification_3'] as $col) {
                $v = $row->{$col} ?? null;
                if ($v !== null && $v !== '') {
                    $qualifications[] = $v;
                }
            }

            $responsibilities = [];
            foreach (['responsibility_1', 'responsibility_2', 'responsibility_3'] as $col) {
                $v = $row->{$col} ?? null;
                if ($v !== null && $v !== '') {
                    $responsibilities[] = $v;
                }
            }

            $payload = [
                'purposes' => json_encode($purposes, JSON_UNESCAPED_UNICODE),
                'qualifications' => json_encode($qualifications, JSON_UNESCAPED_UNICODE),
                'responsibilities' => json_encode($responsibilities, JSON_UNESCAPED_UNICODE),
            ];

            DB::table('personnel_requests')->where('id', $row->id)->update($payload);
        }

        Schema::table('personnel_requests', function (Blueprint $table) {
            $table->dropColumn([
                'purpose_1',
                'purpose_2',
                'qualification_1',
                'qualification_2',
                'qualification_3',
                'responsibility_1',
                'responsibility_2',
                'responsibility_3',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('personnel_requests', function (Blueprint $table) {
            $table->text('purpose_1')->nullable();
            $table->text('purpose_2')->nullable();
            $table->text('qualification_1')->nullable();
            $table->text('qualification_2')->nullable();
            $table->text('qualification_3')->nullable();
            $table->text('responsibility_1')->nullable();
            $table->text('responsibility_2')->nullable();
            $table->text('responsibility_3')->nullable();
        });

        foreach (DB::table('personnel_requests')->orderBy('id')->cursor() as $row) {
            $purposes = [];
            if (! empty($row->purposes)) {
                $decoded = json_decode($row->purposes, true);
                $purposes = is_array($decoded) ? $decoded : [];
            }
            $qualifications = [];
            if (! empty($row->qualifications)) {
                $decoded = json_decode($row->qualifications, true);
                $qualifications = is_array($decoded) ? $decoded : [];
            }
            $responsibilities = [];
            if (! empty($row->responsibilities)) {
                $decoded = json_decode($row->responsibilities, true);
                $responsibilities = is_array($decoded) ? $decoded : [];
            }

            DB::table('personnel_requests')->where('id', $row->id)->update([
                'purpose_1' => $purposes[0] ?? null,
                'purpose_2' => $purposes[1] ?? null,
                'qualification_1' => $qualifications[0] ?? null,
                'qualification_2' => $qualifications[1] ?? null,
                'qualification_3' => $qualifications[2] ?? null,
                'responsibility_1' => $responsibilities[0] ?? null,
                'responsibility_2' => $responsibilities[1] ?? null,
                'responsibility_3' => $responsibilities[2] ?? null,
            ]);
        }

        Schema::table('personnel_requests', function (Blueprint $table) {
            $table->dropColumn(['purposes', 'qualifications', 'responsibilities']);
        });
    }
};
