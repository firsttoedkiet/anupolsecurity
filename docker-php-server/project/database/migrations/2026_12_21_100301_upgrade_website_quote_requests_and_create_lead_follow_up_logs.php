<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_quote_requests')) {
            Schema::table('website_quote_requests', function (Blueprint $table): void {
                if (!Schema::hasColumn('website_quote_requests', 'lead_channel')) {
                    $table->string('lead_channel', 30)->default('website')->after('ip_address');
                }
                if (!Schema::hasColumn('website_quote_requests', 'status')) {
                    $table->string('status', 30)->default('new')->after('lead_channel');
                }
                if (!Schema::hasColumn('website_quote_requests', 'deal_stage')) {
                    $table->string('deal_stage', 40)->nullable()->after('status');
                }
                if (!Schema::hasColumn('website_quote_requests', 'assigned_to')) {
                    $table->unsignedBigInteger('assigned_to')->nullable()->after('deal_stage');
                }
                if (!Schema::hasColumn('website_quote_requests', 'follow_up_date')) {
                    $table->date('follow_up_date')->nullable()->after('assigned_to');
                }
                if (!Schema::hasColumn('website_quote_requests', 'last_contacted_at')) {
                    $table->timestamp('last_contacted_at')->nullable()->after('follow_up_date');
                }
                if (!Schema::hasColumn('website_quote_requests', 'visit_date')) {
                    $table->date('visit_date')->nullable()->after('last_contacted_at');
                }
                if (!Schema::hasColumn('website_quote_requests', 'lost_reason')) {
                    $table->text('lost_reason')->nullable()->after('visit_date');
                }
                if (!Schema::hasColumn('website_quote_requests', 'converted_client_id')) {
                    $table->unsignedBigInteger('converted_client_id')->nullable()->after('lost_reason');
                }
                if (!Schema::hasColumn('website_quote_requests', 'converted_quotation_id')) {
                    $table->unsignedBigInteger('converted_quotation_id')->nullable()->after('converted_client_id');
                }
                if (!Schema::hasColumn('website_quote_requests', 'response_note')) {
                    $table->text('response_note')->nullable()->after('converted_quotation_id');
                }
            });
        }

        if (!Schema::hasTable('lead_follow_up_logs')) {
            Schema::create('lead_follow_up_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->unsignedBigInteger('website_quote_request_id')->index();
                $table->unsignedBigInteger('contacted_by')->nullable();
                $table->timestamp('contacted_at')->nullable();
                $table->string('channel', 30)->nullable();
                $table->text('outcome')->nullable();
                $table->date('next_follow_up_date')->nullable();
                $table->text('next_action')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lead_follow_up_logs')) {
            Schema::dropIfExists('lead_follow_up_logs');
        }

        if (Schema::hasTable('website_quote_requests')) {
            Schema::table('website_quote_requests', function (Blueprint $table): void {
                $columns = [
                    'lead_channel',
                    'status',
                    'deal_stage',
                    'assigned_to',
                    'follow_up_date',
                    'last_contacted_at',
                    'visit_date',
                    'lost_reason',
                    'converted_client_id',
                    'converted_quotation_id',
                    'response_note',
                ];

                $existing = array_values(array_filter($columns, fn (string $col): bool => Schema::hasColumn('website_quote_requests', $col)));
                if (!empty($existing)) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};
