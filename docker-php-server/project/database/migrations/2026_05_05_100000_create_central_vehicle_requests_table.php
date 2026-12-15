<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_vehicle_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('document_no', 50)->index();
            $table->date('request_date');

            $table->string('address_to', 255)->nullable()->comment('เรียน');
            $table->string('address_via', 255)->nullable()->comment('ผ่าน');
            $table->string('requester_name', 255);
            $table->string('requester_position', 255)->nullable();

            $table->string('destination', 500);
            $table->text('trip_purpose')->nullable();
            $table->unsignedSmallInteger('passenger_count')->nullable();

            $table->date('depart_date')->nullable();
            $table->string('depart_time', 8)->nullable();
            $table->decimal('depart_odometer_km', 12, 1)->nullable();

            $table->date('return_date')->nullable();
            $table->string('return_time', 8)->nullable();
            $table->decimal('return_odometer_km', 12, 1)->nullable();

            $table->string('signer_requester_name', 255)->nullable();
            $table->string('signer_requester_signature', 500)->nullable();
            $table->date('signer_requester_date')->nullable();

            $table->string('signer_driver_name', 255)->nullable();
            $table->string('signer_driver_position', 255)->nullable();
            $table->string('signer_driver_signature', 500)->nullable();
            $table->date('signer_driver_date')->nullable();

            $table->string('signer_supervisor_name', 255)->nullable();
            $table->string('signer_supervisor_position', 255)->nullable();
            $table->string('signer_supervisor_signature', 500)->nullable();
            $table->date('signer_supervisor_date')->nullable();

            $table->string('signer_md_name', 255)->nullable();
            $table->string('signer_md_position', 255)->nullable();
            $table->string('signer_md_company_line', 500)->nullable();
            $table->string('signer_md_signature', 500)->nullable();
            $table->date('signer_md_date')->nullable();

            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_vehicle_requests');
    }
};
