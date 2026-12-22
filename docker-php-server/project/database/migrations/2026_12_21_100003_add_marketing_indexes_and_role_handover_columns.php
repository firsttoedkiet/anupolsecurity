<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoice_new')) {
            Schema::table('invoice_new', function (Blueprint $table) {
                if (!Schema::hasColumn('invoice_new', 'security_employment_contract_id')) {
                    $table->unsignedBigInteger('security_employment_contract_id')->nullable();
                }
            });

            $this->addIndexIfMissing('invoice_new', 'client_id', 'invoice_new_client_id_idx');
            $this->addIndexIfMissing('invoice_new', 'client_location_id', 'invoice_new_client_location_id_idx');
            $this->addIndexIfMissing('invoice_new', 'security_employment_contract_id', 'invoice_new_sec_contract_id_idx');
        }

        if (Schema::hasTable('receipts')) {
            $this->addIndexIfMissing('receipts', 'client_id', 'receipts_client_id_idx');
            $this->addIndexIfMissing('receipts', 'invoice_new_id', 'receipts_invoice_new_id_idx');
        }

        if (Schema::hasTable('stock_requisitions')) {
            $this->addIndexIfMissing('stock_requisitions', 'client_location_id', 'stock_requisitions_client_location_id_idx');
        }

        if (Schema::hasTable('security_employment_contracts')) {
            $this->addIndexIfMissing(
                'security_employment_contracts',
                'employer_client_location_id',
                'sec_contracts_employer_location_id_idx'
            );
        }

        $handoverTables = [
            'quotations' => 'quotations_assigned_role_id_idx',
            'security_employment_contracts' => 'sec_contracts_assigned_role_id_idx',
            'site_survey_infos' => 'site_survey_infos_assigned_role_id_idx',
            'personnel_requests' => 'personnel_requests_assigned_role_id_idx',
            'website_quote_requests' => 'website_quote_requests_assigned_role_id_idx',
        ];

        foreach ($handoverTables as $tableName => $indexName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            if (!Schema::hasColumn($tableName, 'assigned_role_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('assigned_role_id')->nullable();
                });
            }

            $this->addIndexIfMissing($tableName, 'assigned_role_id', $indexName);
        }
    }

    public function down(): void
    {
        $handoverTables = [
            'quotations' => 'quotations_assigned_role_id_idx',
            'security_employment_contracts' => 'sec_contracts_assigned_role_id_idx',
            'site_survey_infos' => 'site_survey_infos_assigned_role_id_idx',
            'personnel_requests' => 'personnel_requests_assigned_role_id_idx',
            'website_quote_requests' => 'website_quote_requests_assigned_role_id_idx',
        ];

        foreach ($handoverTables as $tableName => $indexName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $this->dropIndexIfExists($tableName, $indexName);

            if (Schema::hasColumn($tableName, 'assigned_role_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('assigned_role_id');
                });
            }
        }

        if (Schema::hasTable('security_employment_contracts')) {
            $this->dropIndexIfExists('security_employment_contracts', 'sec_contracts_employer_location_id_idx');
        }

        if (Schema::hasTable('stock_requisitions')) {
            $this->dropIndexIfExists('stock_requisitions', 'stock_requisitions_client_location_id_idx');
        }

        if (Schema::hasTable('receipts')) {
            $this->dropIndexIfExists('receipts', 'receipts_client_id_idx');
            $this->dropIndexIfExists('receipts', 'receipts_invoice_new_id_idx');
        }

        if (Schema::hasTable('invoice_new')) {
            $this->dropIndexIfExists('invoice_new', 'invoice_new_client_id_idx');
            $this->dropIndexIfExists('invoice_new', 'invoice_new_client_location_id_idx');
            $this->dropIndexIfExists('invoice_new', 'invoice_new_sec_contract_id_idx');

            if (Schema::hasColumn('invoice_new', 'security_employment_contract_id')) {
                Schema::table('invoice_new', function (Blueprint $table) {
                    $table->dropColumn('security_employment_contract_id');
                });
            }
        }
    }

    private function addIndexIfMissing(string $table, string $column, string $indexName): void
    {
        if (!Schema::hasColumn($table, $column)) {
            return;
        }

        if ($this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($column, $indexName) {
            $table->index($column, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!$this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($indexName) {
            $table->dropIndex($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        return count($rows) > 0;
    }
};
