<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->text('footer_note_1')->nullable()->after('notes');
            $table->text('footer_note_2')->nullable()->after('footer_note_1');
            $table->text('footer_note_3')->nullable()->after('footer_note_2');
            $table->text('footer_note_4')->nullable()->after('footer_note_3');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn(['footer_note_1', 'footer_note_2', 'footer_note_3', 'footer_note_4']);
        });
    }
};
