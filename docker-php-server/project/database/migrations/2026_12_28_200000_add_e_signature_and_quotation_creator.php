<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'e_signature_path')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('e_signature_path', 255)->nullable();
            });
        }

        if (!Schema::hasColumn('quotations', 'created_by')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->unsignedBigInteger('created_by')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'e_signature_path')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('e_signature_path'));
        }
        if (Schema::hasColumn('quotations', 'created_by')) {
            Schema::table('quotations', fn (Blueprint $table) => $table->dropColumn('created_by'));
        }
    }
};
