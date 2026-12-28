<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fail fast (with a readable report) before touching the schema. The same
        // checks are available as plain SQL in scripts/check_document_duplicates.sql
        // so operations can dry-run them before deploying this migration.
        $this->assertNoDuplicates('quotations', ['parent_id', 'quotation_prefix_id']);
        $this->assertNoDuplicates('invoice_new', ['parent_id', 'invoice_prefix_id']);
        $this->assertNoDuplicates('invoice_new', ['parent_id', 'ref_no'], 'ref_no IS NOT NULL');
        $this->assertNoDuplicates('receipts', ['parent_id', 'receipt_prefix_id']);
        $this->assertNoDuplicates('receipts', ['parent_id', 'ref_no'], 'ref_no IS NOT NULL');
        $this->assertNoDuplicates('credit_note_tax_invoices', ['parent_id', 'credit_note_prefix_id']);
        $this->assertNoDuplicates('credit_note_tax_invoices', ['parent_id', 'ref_no'], 'ref_no IS NOT NULL');
        $this->assertNoDuplicates('purchase_requests', ['parent_id', 'document_no']);
        $this->assertNoDuplicates('purchase_orders', ['parent_id', 'document_no']);
        $this->assertNoDuplicates('goods_receipts', ['parent_id', 'reference_no']);
        $this->assertNoDuplicates('stock_requisitions', ['parent_id', 'requisition_no']);

        Schema::table('quotations', function (Blueprint $table) {
            $table->unique(['parent_id', 'quotation_prefix_id'], 'quotations_parent_prefix_unique');
        });

        Schema::table('invoice_new', function (Blueprint $table) {
            $table->unique(['parent_id', 'invoice_prefix_id'], 'invoice_new_parent_prefix_unique');
            $table->unique(['parent_id', 'ref_no'], 'invoice_new_parent_ref_no_unique');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->unique(['parent_id', 'receipt_prefix_id'], 'receipts_parent_prefix_unique');
            $table->unique(['parent_id', 'ref_no'], 'receipts_parent_ref_no_unique');
        });

        Schema::table('credit_note_tax_invoices', function (Blueprint $table) {
            $table->unique(['parent_id', 'credit_note_prefix_id'], 'credit_notes_parent_prefix_unique');
            $table->unique(['parent_id', 'ref_no'], 'credit_notes_parent_ref_no_unique');
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->unique(['parent_id', 'document_no'], 'purchase_requests_parent_document_no_unique');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->unique(['parent_id', 'document_no'], 'purchase_orders_parent_document_no_unique');
        });

        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->unique(['parent_id', 'reference_no'], 'goods_receipts_parent_reference_no_unique');
        });

        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->unique(['parent_id', 'requisition_no'], 'stock_requisitions_parent_requisition_no_unique');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropUnique('quotations_parent_prefix_unique');
        });

        Schema::table('invoice_new', function (Blueprint $table) {
            $table->dropUnique('invoice_new_parent_prefix_unique');
            $table->dropUnique('invoice_new_parent_ref_no_unique');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique('receipts_parent_prefix_unique');
            $table->dropUnique('receipts_parent_ref_no_unique');
        });

        Schema::table('credit_note_tax_invoices', function (Blueprint $table) {
            $table->dropUnique('credit_notes_parent_prefix_unique');
            $table->dropUnique('credit_notes_parent_ref_no_unique');
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropUnique('purchase_requests_parent_document_no_unique');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropUnique('purchase_orders_parent_document_no_unique');
        });

        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->dropUnique('goods_receipts_parent_reference_no_unique');
        });

        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->dropUnique('stock_requisitions_parent_requisition_no_unique');
        });
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function assertNoDuplicates(string $table, array $columns, ?string $where = null): void
    {
        $query = DB::table($table)
            ->select($columns)
            ->selectRaw('COUNT(*) as duplicate_count')
            ->groupBy($columns)
            ->havingRaw('COUNT(*) > 1');

        if ($where !== null) {
            $query->whereRaw($where);
        }

        $duplicates = $query->orderByDesc('duplicate_count')->limit(50)->get();

        if ($duplicates->isEmpty()) {
            return;
        }

        $details = $duplicates->map(function ($row) use ($columns) {
            $parts = [];
            foreach ($columns as $column) {
                $parts[] = $column . '=' . var_export($row->{$column}, true);
            }

            return implode(', ', $parts) . ' (' . $row->duplicate_count . ' rows)';
        })->implode('; ');

        throw new \RuntimeException(sprintf(
            'Cannot add a unique index on %s(%s): existing duplicate values found: %s. '
            . 'Run scripts/check_document_duplicates.sql to review them, fix the affected rows, then re-run this migration.',
            $table,
            implode(', ', $columns),
            $details
        ));
    }
};
