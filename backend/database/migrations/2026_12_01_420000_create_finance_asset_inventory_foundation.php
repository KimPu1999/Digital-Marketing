<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_asset_categories')) {
            Schema::create('finance_asset_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('classification')->default('tangible');
                $table->decimal('capitalization_threshold', 20, 2)->default(0);
                $table->unsignedInteger('default_useful_life_months')->nullable();
                $table->decimal('default_residual_value', 20, 2)->default(0);
                $table->string('default_depreciation_method')->default('straight_line');
                $table->foreignId('asset_account_id')->nullable()->constrained('finance_accounting_accounts')->nullOnDelete();
                $table->foreignId('accumulated_depreciation_account_id')->nullable()->constrained('finance_accounting_accounts')->nullOnDelete();
                $table->foreignId('depreciation_expense_account_id')->nullable()->constrained('finance_accounting_accounts')->nullOnDelete();
                $table->string('status')->default('active')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_asset_policy_versions')) {
            Schema::create('finance_asset_policy_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('category_id')->constrained('finance_asset_categories')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->string('depreciation_method');
                $table->unsignedInteger('useful_life_months');
                $table->decimal('residual_value', 20, 2)->default(0);
                $table->string('period_convention')->default('full_month');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status')->default('draft')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['category_id', 'version']);
                $table->index(['category_id', 'status', 'effective_from']);
            });
        }

        if (! Schema::hasTable('finance_fixed_assets')) {
            Schema::create('finance_fixed_assets', function (Blueprint $table): void {
                $table->id();
                $table->string('asset_code')->unique();
                $table->string('qr_token')->unique();
                $table->foreignId('category_id')->constrained('finance_asset_categories')->restrictOnDelete();
                $table->foreignId('policy_version_id')->nullable()->constrained('finance_asset_policy_versions')->restrictOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('brand')->nullable();
                $table->string('model')->nullable();
                $table->string('serial_number')->nullable();
                $table->string('legal_owner')->nullable();
                $table->string('legal_entity')->nullable();
                $table->foreignId('supplier_id')->nullable()->constrained('finance_vendors')->nullOnDelete();
                $table->string('purchase_order_reference')->nullable();
                $table->string('supplier_bill_reference')->nullable();
                $table->date('acquisition_date')->nullable();
                $table->date('available_for_use_date')->nullable();
                $table->decimal('acquisition_cost', 20, 2)->default(0);
                $table->decimal('capitalized_cost', 20, 2)->default(0);
                $table->char('currency', 3);
                $table->unsignedInteger('useful_life_months')->nullable();
                $table->decimal('residual_value', 20, 2)->default(0);
                $table->string('depreciation_method')->default('straight_line');
                $table->decimal('accumulated_depreciation', 20, 2)->default(0);
                $table->decimal('accumulated_impairment', 20, 2)->default(0);
                $table->string('branch')->nullable();
                $table->string('department')->nullable();
                $table->string('location')->nullable();
                $table->foreignId('custodian_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('warranty_expires_at')->nullable();
                $table->string('physical_condition')->default('good');
                $table->string('operational_status')->default('draft')->index();
                $table->string('accounting_status')->default('not_recognized')->index();
                $table->string('capitalization_reference')->nullable();
                $table->string('capitalization_evidence_reference')->nullable();
                $table->foreignId('capitalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('capitalized_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['category_id', 'operational_status']);
                $table->index(['legal_entity', 'accounting_status']);
                $table->index(['location', 'custodian_id']);
            });
        }

        if (! Schema::hasTable('finance_asset_depreciation_occurrences')) {
            Schema::create('finance_asset_depreciation_occurrences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('asset_id')->constrained('finance_fixed_assets')->cascadeOnDelete();
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('opening_carrying_amount', 20, 2);
                $table->decimal('depreciation_amount', 20, 2);
                $table->decimal('closing_carrying_amount', 20, 2);
                $table->json('calculation_snapshot');
                $table->string('status')->default('prepared')->index();
                $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('idempotency_key')->unique();
                $table->timestamps();
                $table->unique(['asset_id', 'period_start', 'period_end']);
                $table->index(['asset_id', 'status', 'period_start']);
            });
        }

        if (! Schema::hasTable('finance_asset_assignments')) {
            Schema::create('finance_asset_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('asset_id')->constrained('finance_fixed_assets')->cascadeOnDelete();
                $table->foreignId('custodian_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('department')->nullable();
                $table->string('location')->nullable();
                $table->date('assigned_at');
                $table->date('expected_return_at')->nullable();
                $table->date('returned_at')->nullable();
                $table->string('condition_at_checkout')->nullable();
                $table->string('condition_at_return')->nullable();
                $table->string('acknowledgment_reference')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['asset_id', 'returned_at']);
            });
        }

        if (! Schema::hasTable('finance_inventory_items')) {
            Schema::create('finance_inventory_items', function (Blueprint $table): void {
                $table->id();
                $table->string('sku')->unique();
                $table->string('name');
                $table->string('category')->nullable();
                $table->text('description')->nullable();
                $table->string('barcode')->nullable()->unique();
                $table->string('unit_of_measure')->default('unit');
                $table->string('tracking_method')->default('none');
                $table->string('valuation_method')->default('fifo');
                $table->decimal('reorder_level', 20, 8)->default(0);
                $table->decimal('safety_stock', 20, 8)->default(0);
                $table->string('legal_owner')->nullable();
                $table->string('status')->default('active')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_inventory_warehouses')) {
            Schema::create('finance_inventory_warehouses', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('legal_entity')->nullable();
                $table->string('branch')->nullable();
                $table->string('status')->default('active')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_inventory_movements')) {
            Schema::create('finance_inventory_movements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('item_id')->constrained('finance_inventory_items')->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained('finance_inventory_warehouses')->restrictOnDelete();
                $table->foreignId('destination_warehouse_id')->nullable()->constrained('finance_inventory_warehouses')->restrictOnDelete();
                $table->string('movement_type')->index();
                $table->decimal('quantity', 20, 8);
                $table->decimal('unit_cost', 20, 8)->default(0);
                $table->decimal('total_cost', 20, 8)->default(0);
                $table->char('currency', 3);
                $table->string('source_type')->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('idempotency_key')->unique();
                $table->json('valuation_snapshot')->nullable();
                $table->date('occurred_at');
                $table->string('status')->default('posted')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['item_id', 'warehouse_id', 'occurred_at']);
                $table->index(['source_type', 'source_id']);
            });
        }

        if (! Schema::hasTable('finance_inventory_valuation_layers')) {
            Schema::create('finance_inventory_valuation_layers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('item_id')->constrained('finance_inventory_items')->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained('finance_inventory_warehouses')->restrictOnDelete();
                $table->foreignId('movement_id')->constrained('finance_inventory_movements')->restrictOnDelete();
                $table->decimal('quantity_received', 20, 8);
                $table->decimal('quantity_remaining', 20, 8);
                $table->decimal('unit_cost', 20, 8);
                $table->char('currency', 3);
                $table->date('received_at');
                $table->timestamps();
                $table->index(['item_id', 'warehouse_id', 'quantity_remaining', 'received_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_inventory_valuation_layers');
        Schema::dropIfExists('finance_inventory_movements');
        Schema::dropIfExists('finance_inventory_warehouses');
        Schema::dropIfExists('finance_inventory_items');
        Schema::dropIfExists('finance_asset_assignments');
        Schema::dropIfExists('finance_asset_depreciation_occurrences');
        Schema::dropIfExists('finance_fixed_assets');
        Schema::dropIfExists('finance_asset_policy_versions');
        Schema::dropIfExists('finance_asset_categories');
    }
};
