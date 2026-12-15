<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referral_forms', function (Blueprint $table) {
            $table->string('subject_line', 500)->nullable()->after('document_no');
            $table->text('recipient_line')->nullable()->after('subject_line');
            $table->text('attachment_description')->nullable()->after('recipient_line');
            $table->text('body_letter')->nullable()->after('attachment_description');
            $table->string('contact_1_name', 255)->nullable()->after('body_letter');
            $table->string('contact_1_phone', 100)->nullable()->after('contact_1_name');
            $table->string('contact_2_name', 255)->nullable()->after('contact_1_phone');
            $table->string('contact_2_phone', 100)->nullable()->after('contact_2_name');
            $table->string('signatory_name', 255)->nullable()->after('contact_2_phone');
            $table->string('signatory_position', 255)->nullable()->after('signatory_name');
            $table->string('roster_org_title', 500)->nullable()->after('signatory_position');
        });

        Schema::create('referral_form_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_form_id')->constrained('referral_forms')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no')->default(0);
            $table->unsignedBigInteger('employee_user_id')->nullable();
            $table->string('full_name');
            $table->string('employee_code', 100)->nullable();
            $table->string('position')->nullable();
            $table->string('remark', 500)->nullable();
            $table->string('phone', 100)->nullable();
            $table->timestamps();

            $table->foreign('employee_user_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['referral_form_id', 'line_no']);
        });

        if (Schema::hasTable('referral_forms')) {
            $rows = DB::table('referral_forms')->select('id', 'employee_user_id', 'employee_full_name', 'employee_code', 'position', 'phone')->get();
            foreach ($rows as $row) {
                DB::table('referral_form_employees')->insert([
                    'referral_form_id' => $row->id,
                    'line_no' => 0,
                    'employee_user_id' => $row->employee_user_id,
                    'full_name' => $row->employee_full_name,
                    'employee_code' => $row->employee_code,
                    'position' => $row->position,
                    'remark' => null,
                    'phone' => $row->phone,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('referral_forms')->whereNull('subject_line')->update([
                'subject_line' => 'ขอส่งตัวและประวัติพนักงานรักษาความปลอดภัย',
                'recipient_line' => '(กรุณาแก้ไขชื่อผู้รับ / เรียน)',
                'body_letter' => '(กรุณาแก้ไขเนื้อหาหนังสือให้ตรงกรณีจริง)',
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_form_employees');

        Schema::table('referral_forms', function (Blueprint $table) {
            $table->dropColumn([
                'subject_line',
                'recipient_line',
                'attachment_description',
                'body_letter',
                'contact_1_name',
                'contact_1_phone',
                'contact_2_name',
                'contact_2_phone',
                'signatory_name',
                'signatory_position',
                'roster_org_title',
            ]);
        });
    }
};
