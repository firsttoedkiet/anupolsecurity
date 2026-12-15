<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referral_forms')
            && Schema::hasTable('referral_form_contacts')
            && Schema::hasColumn('referral_forms', 'contact_1_name')) {
            $forms = DB::table('referral_forms')->select(
                'id',
                'contact_1_name',
                'contact_1_phone',
                'contact_2_name',
                'contact_2_phone'
            )->get();

            foreach ($forms as $f) {
                $existing = DB::table('referral_form_contacts')->where('referral_form_id', $f->id)->count();
                if ($existing > 0) {
                    continue;
                }
                $lineNo = 0;
                $now = now();
                if (trim((string) ($f->contact_1_name ?? '')) !== '' || trim((string) ($f->contact_1_phone ?? '')) !== '') {
                    DB::table('referral_form_contacts')->insert([
                        'referral_form_id' => $f->id,
                        'line_no' => $lineNo,
                        'contact_name' => trim((string) ($f->contact_1_name ?? '')),
                        'contact_phone' => trim((string) ($f->contact_1_phone ?? '')),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $lineNo++;
                }
                if (trim((string) ($f->contact_2_name ?? '')) !== '' || trim((string) ($f->contact_2_phone ?? '')) !== '') {
                    DB::table('referral_form_contacts')->insert([
                        'referral_form_id' => $f->id,
                        'line_no' => $lineNo,
                        'contact_name' => trim((string) ($f->contact_2_name ?? '')),
                        'contact_phone' => trim((string) ($f->contact_2_phone ?? '')),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if (Schema::hasTable('referral_form_employees') && Schema::hasColumn('referral_form_employees', 'employee_code')) {
            Schema::table('referral_form_employees', function (Blueprint $table) {
                $table->dropColumn('employee_code');
            });
        }

        if (! Schema::hasTable('referral_forms')) {
            return;
        }

        if (Schema::hasColumn('referral_forms', 'employee_user_id')) {
            Schema::table('referral_forms', function (Blueprint $table) {
                $table->dropForeign(['employee_user_id']);
            });
        }

        $toDrop = array_values(array_filter([
            Schema::hasColumn('referral_forms', 'employee_user_id') ? 'employee_user_id' : null,
            Schema::hasColumn('referral_forms', 'employee_full_name') ? 'employee_full_name' : null,
            Schema::hasColumn('referral_forms', 'employee_code') ? 'employee_code' : null,
            Schema::hasColumn('referral_forms', 'position') ? 'position' : null,
            Schema::hasColumn('referral_forms', 'phone') ? 'phone' : null,
            Schema::hasColumn('referral_forms', 'department') ? 'department' : null,
            Schema::hasColumn('referral_forms', 'from_site') ? 'from_site' : null,
            Schema::hasColumn('referral_forms', 'to_site') ? 'to_site' : null,
            Schema::hasColumn('referral_forms', 'contact_1_name') ? 'contact_1_name' : null,
            Schema::hasColumn('referral_forms', 'contact_1_phone') ? 'contact_1_phone' : null,
            Schema::hasColumn('referral_forms', 'contact_2_name') ? 'contact_2_name' : null,
            Schema::hasColumn('referral_forms', 'contact_2_phone') ? 'contact_2_phone' : null,
        ]));

        if ($toDrop !== []) {
            Schema::table('referral_forms', function (Blueprint $table) use ($toDrop) {
                $table->dropColumn($toDrop);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('referral_form_employees') && ! Schema::hasColumn('referral_form_employees', 'employee_code')) {
            Schema::table('referral_form_employees', function (Blueprint $table) {
                $table->string('employee_code', 100)->nullable()->after('full_name');
            });
        }

        if (! Schema::hasTable('referral_forms')) {
            return;
        }

        Schema::table('referral_forms', function (Blueprint $table) {
            if (! Schema::hasColumn('referral_forms', 'employee_user_id')) {
                $table->unsignedBigInteger('employee_user_id')->nullable()->after('document_no');
            }
            if (! Schema::hasColumn('referral_forms', 'employee_full_name')) {
                $table->string('employee_full_name')->nullable()->after('employee_user_id');
            }
            if (! Schema::hasColumn('referral_forms', 'employee_code')) {
                $table->string('employee_code', 100)->nullable()->after('employee_full_name');
            }
            if (! Schema::hasColumn('referral_forms', 'position')) {
                $table->string('position')->nullable()->after('employee_code');
            }
            if (! Schema::hasColumn('referral_forms', 'department')) {
                $table->string('department')->nullable()->after('position');
            }
            if (! Schema::hasColumn('referral_forms', 'phone')) {
                $table->string('phone', 100)->nullable()->after('department');
            }
            if (! Schema::hasColumn('referral_forms', 'from_site')) {
                $table->text('from_site')->nullable()->after('document_date');
            }
            if (! Schema::hasColumn('referral_forms', 'to_site')) {
                $table->text('to_site')->nullable()->after('from_site');
            }
            if (! Schema::hasColumn('referral_forms', 'contact_1_name')) {
                $table->string('contact_1_name', 255)->nullable()->after('body_letter');
            }
            if (! Schema::hasColumn('referral_forms', 'contact_1_phone')) {
                $table->string('contact_1_phone', 100)->nullable()->after('contact_1_name');
            }
            if (! Schema::hasColumn('referral_forms', 'contact_2_name')) {
                $table->string('contact_2_name', 255)->nullable()->after('contact_1_phone');
            }
            if (! Schema::hasColumn('referral_forms', 'contact_2_phone')) {
                $table->string('contact_2_phone', 100)->nullable()->after('contact_2_name');
            }
        });

        if (Schema::hasColumn('referral_forms', 'employee_user_id')) {
            Schema::table('referral_forms', function (Blueprint $table) {
                $table->foreign('employee_user_id')->references('id')->on('users')->onDelete('set null');
            });
        }
    }
};
