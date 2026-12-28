<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Central approval engine (TOR SYS-04):
     *
     *  - approval_matrix_rules : who may decide, by module + amount band
     *  - approval_delegates    : temporary delegation windows
     *  - approval_decisions    : immutable decision log (inbox + module UI)
     *
     * The inbox itself is read-through from each module's own status column
     * (registry in App\Services\ApprovalService) so existing approve/reject
     * endpoints never drift from a duplicate pending-state table.
     * All operations are guarded with hasTable/hasColumn so this migration
     * is safe to re-run.
     */
    public function up(): void
    {
        if (! Schema::hasTable('approval_matrix_rules')) {
            Schema::create('approval_matrix_rules', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('module', 64);
                // Amount band this rule covers (NULL = unbounded).
                $table->decimal('min_amount', 15, 2)->nullable();
                $table->decimal('max_amount', 15, 2)->nullable();
                // Permission (spatie) required to decide within the band.
                $table->string('permission', 120);
                $table->string('label', 190)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['parent_id', 'module'], 'amr_parent_module_index');
            });
        }

        if (! Schema::hasTable('approval_delegates')) {
            Schema::create('approval_delegates', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedBigInteger('from_user_id');
                $table->unsignedBigInteger('to_user_id');
                // NULL modules = all approval modules; else JSON array of slugs.
                $table->json('modules')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['from_user_id', 'ends_at'], 'ad_from_active_index');
                $table->index(['to_user_id', 'ends_at'], 'ad_to_active_index');
            });
        }

        if (! Schema::hasTable('approval_decisions')) {
            Schema::create('approval_decisions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('module', 64);
                $table->unsignedBigInteger('record_id');
                $table->string('action', 20); // approved | rejected | returned
                $table->decimal('amount', 15, 2)->nullable();
                $table->unsignedBigInteger('decided_by')->nullable();
                // Set when the decider acted through an active delegation.
                $table->unsignedBigInteger('on_behalf_of')->nullable();
                $table->text('reason')->nullable();
                $table->string('source', 20)->default('inbox'); // inbox | module | api
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['module', 'record_id'], 'ad_module_record_index');
                $table->index(['parent_id', 'created_at'], 'ad_parent_created_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_decisions');
        Schema::dropIfExists('approval_delegates');
        Schema::dropIfExists('approval_matrix_rules');
    }
};
