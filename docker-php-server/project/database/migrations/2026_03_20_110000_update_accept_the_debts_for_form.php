<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('accept_the_debts', function (Blueprint $table) {
            $table->string('employee_code')->nullable()->after('debtor_name')->comment('รหัสพนักงาน');
            $table->date('start_date')->nullable()->after('employee_code')->comment('วันเริ่มงาน');
            $table->string('department')->nullable()->after('start_date')->comment('ประจำหน่วยงาน');
            $table->string('company_name')->nullable()->after('department')->comment('บริษัท');
            $table->date('incident_date')->nullable()->after('description')->comment('เหตุเกิดเมื่อวันที่');
        });

        Schema::create('accept_the_debt_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accept_the_debt_id')->constrained()->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->date('installment_date')->nullable()->comment('ค่าแรงงวดวันที่');
            $table->decimal('amount', 15, 2)->default(0)->comment('จำนวนเงิน');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('accept_the_debt_installments');

        Schema::table('accept_the_debts', function (Blueprint $table) {
            $table->dropColumn(['employee_code', 'start_date', 'department', 'company_name', 'incident_date']);
        });
    }
};
