<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoice_new_items') && ! Schema::hasColumn('invoice_new_items', 'notes_extra')) {
            Schema::table('invoice_new_items', function (Blueprint $table) {
                $table->text('notes_extra')->nullable()->after('notes');
            });
        }

        if (Schema::hasTable('receipt_items') && ! Schema::hasColumn('receipt_items', 'notes_extra')) {
            Schema::table('receipt_items', function (Blueprint $table) {
                $table->text('notes_extra')->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoice_new_items') && Schema::hasColumn('invoice_new_items', 'notes_extra')) {
            Schema::table('invoice_new_items', function (Blueprint $table) {
                $table->dropColumn('notes_extra');
            });
        }

        if (Schema::hasTable('receipt_items') && Schema::hasColumn('receipt_items', 'notes_extra')) {
            Schema::table('receipt_items', function (Blueprint $table) {
                $table->dropColumn('notes_extra');
            });
        }
    }
};
