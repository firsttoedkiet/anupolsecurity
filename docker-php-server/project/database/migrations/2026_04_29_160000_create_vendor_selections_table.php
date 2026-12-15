<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_selections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('document_no', 50)->index();
            $table->string('company_name', 500);
            $table->text('address')->nullable();
            $table->string('phone', 80)->nullable();
            $table->string('year_established', 32)->nullable();
            $table->string('business_type', 500)->nullable();
            $table->text('products_services')->nullable();
            $table->text('capacity_description')->nullable();
            $table->json('contacts')->nullable();
            $table->boolean('attach_certification')->default(false);
            $table->boolean('attach_vat')->default(false);
            $table->boolean('attach_id_card')->default(false);
            $table->boolean('attach_other')->default(false);
            $table->string('attach_other_specify', 500)->nullable();
            $table->string('informant_name', 255)->nullable();
            $table->date('informant_date')->nullable();
            $table->json('evaluations')->nullable();
            $table->string('selection_result', 16)->nullable();
            $table->text('selection_reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_selections');
    }
};
