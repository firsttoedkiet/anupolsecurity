<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->string('position')->nullable()->after('guard_id');
            $table->string('employee_code')->nullable()->after('position');
            $table->string('department')->nullable()->after('employee_code');
            $table->string('division')->nullable()->after('department');
            $table->string('leave_unit')->default('day')->after('leave_type')->comment('day|hour');
            $table->date('hourly_leave_date')->nullable();
            $table->time('hourly_from_time')->nullable();
            $table->time('hourly_to_time')->nullable();
            $table->decimal('hourly_hours', 5, 2)->nullable();
            $table->unsignedInteger('total_days')->nullable();
            $table->date('return_to_work_date')->nullable();
            $table->text('contact_during_leave')->nullable();
            $table->string('document_number')->nullable()->comment('เลขที่รับ');
            $table->string('received_by')->nullable()->comment('ผู้รับ');
            $table->timestamp('received_at')->nullable()->comment('วันที่รับ');
        });
    }

    public function down()
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn([
                'position', 'employee_code', 'department', 'division',
                'leave_unit', 'hourly_leave_date', 'hourly_from_time', 'hourly_to_time',
                'hourly_hours', 'total_days', 'return_to_work_date', 'contact_during_leave',
                'document_number', 'received_by', 'received_at'
            ]);
        });
    }
};
