<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->string('code', 50);
                $table->string('name', 255);
                $table->string('tax_id', 20)->nullable();
                $table->text('address')->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 255)->nullable();
                $table->string('credit_terms', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vendor_item_prices')) {
            Schema::create('vendor_item_prices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('vendor_id');
                $table->unsignedBigInteger('stock_item_id');
                $table->decimal('unit_price', 12, 2);
                $table->date('effective_date');
                $table->unsignedBigInteger('purchase_order_id')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
                $table->foreign('stock_item_id')->references('id')->on('stock_items')->onDelete('cascade');
            });
        }

        if (Schema::hasTable('stock_items')) {
            Schema::table('stock_items', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_items', 'guard_deduct_price')) {
                    $table->decimal('guard_deduct_price', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('stock_items', 'min_stock')) {
                    $table->integer('min_stock')->default(0);
                }
                if (!Schema::hasColumn('stock_items', 'item_condition')) {
                    $table->string('item_condition', 20)->default('new');
                }
                if (!Schema::hasColumn('stock_items', 'barcode')) {
                    $table->string('barcode', 100)->nullable();
                }
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'vendor_id')) {
                    $table->unsignedBigInteger('vendor_id')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'is_emergency')) {
                    $table->boolean('is_emergency')->default(false);
                }
                if (!Schema::hasColumn('purchase_orders', 'emergency_reason')) {
                    $table->text('emergency_reason')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'emergency_approved_by')) {
                    $table->unsignedBigInteger('emergency_approved_by')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'emergency_approved_at')) {
                    $table->timestamp('emergency_approved_at')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'closed_reason')) {
                    $table->text('closed_reason')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'closed_by')) {
                    $table->unsignedBigInteger('closed_by')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'closed_at')) {
                    $table->timestamp('closed_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_orders')) {
            $columns = array_values(array_filter(
                [
                    'vendor_id',
                    'is_emergency',
                    'emergency_reason',
                    'emergency_approved_by',
                    'emergency_approved_at',
                    'closed_reason',
                    'closed_by',
                    'closed_at',
                ],
                fn (string $column) => Schema::hasColumn('purchase_orders', $column)
            ));
            if ($columns !== []) {
                Schema::table('purchase_orders', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('stock_items')) {
            $columns = array_values(array_filter(
                ['guard_deduct_price', 'min_stock', 'item_condition', 'barcode'],
                fn (string $column) => Schema::hasColumn('stock_items', $column)
            ));
            if ($columns !== []) {
                Schema::table('stock_items', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('vendor_item_prices')) {
            Schema::dropIfExists('vendor_item_prices');
        }

        if (Schema::hasTable('vendors')) {
            Schema::dropIfExists('vendors');
        }
    }
};
