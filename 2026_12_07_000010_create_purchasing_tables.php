<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email', 254)->nullable();
            $table->integer('lead_time_days')->default(21);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->unique(['id', 'business_id']);
            $table->unique(['business_id', 'name']);
        });

        Schema::create('supplier_prices', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('supplier_id');
            $table->uuid('perfume_variant_id');
            $table->integer('cost');
            $table->string('supplier_sku')->nullable();
            $table->timestampsTz();
            $table->unique(['id', 'business_id']);
            $table->unique(['business_id', 'supplier_id', 'perfume_variant_id'], 'supplier_prices_business_supplier_variant_unique');
            $table->foreign(['supplier_id', 'business_id'])->references(['id', 'business_id'])->on('suppliers');
            $table->foreign(['perfume_variant_id', 'business_id'])->references(['id', 'business_id'])->on('perfume_variants');
            $table->index(['business_id', 'perfume_variant_id', 'cost']);
        });

        Schema::create('catalog_imports', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('supplier_id');
            $table->string('file_path');
            $table->string('status', 20)->default('previewed');
            $table->jsonb('column_mapping');
            $table->jsonb('stats');
            $table->jsonb('errors');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['id', 'business_id']);
            $table->foreign(['supplier_id', 'business_id'])->references(['id', 'business_id'])->on('suppliers');
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('supplier_id');
            $table->string('status', 20)->default('draft');
            $table->integer('total_cost');
            $table->integer('paid')->default(0);
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('expected_at')->nullable();
            $table->timestampTz('received_at')->nullable();
            $table->string('invoice_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->unique(['id', 'business_id']);
            $table->foreign(['supplier_id', 'business_id'])->references(['id', 'business_id'])->on('suppliers');
            $table->index(['business_id', 'supplier_id', 'status']);
        });

        Schema::create('purchase_order_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('purchase_order_id');
            $table->uuid('perfume_variant_id');
            $table->integer('quantity');
            $table->integer('unit_cost');
            $table->integer('received_quantity')->default(0);
            $table->timestampsTz();
            $table->unique(['id', 'business_id']);
            $table->foreign(['purchase_order_id', 'business_id'])->references(['id', 'business_id'])->on('purchase_orders')->cascadeOnDelete();
            $table->foreign(['perfume_variant_id', 'business_id'])->references(['id', 'business_id'])->on('perfume_variants');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE suppliers
                ADD CONSTRAINT suppliers_lead_time_days_check CHECK (lead_time_days >= 0);
            ALTER TABLE supplier_prices
                ADD CONSTRAINT supplier_prices_cost_check CHECK (cost >= 0);
            ALTER TABLE catalog_imports
                ADD CONSTRAINT catalog_imports_status_check CHECK (status IN ('previewed', 'confirmed'));
            ALTER TABLE purchase_orders
                ADD CONSTRAINT purchase_orders_status_check CHECK (status IN ('draft', 'sent', 'paid', 'received', 'cancelled')),
                ADD CONSTRAINT purchase_orders_total_cost_check CHECK (total_cost >= 0),
                ADD CONSTRAINT purchase_orders_paid_check CHECK (paid >= 0);
            ALTER TABLE purchase_order_lines
                ADD CONSTRAINT purchase_order_lines_quantity_check CHECK (quantity > 0),
                ADD CONSTRAINT purchase_order_lines_unit_cost_check CHECK (unit_cost >= 0),
                ADD CONSTRAINT purchase_order_lines_received_quantity_check CHECK (received_quantity BETWEEN 0 AND quantity);
            ALTER TABLE order_lines
                ADD CONSTRAINT order_lines_purchase_order_line_id_business_id_foreign
                FOREIGN KEY (purchase_order_line_id, business_id) REFERENCES purchase_order_lines (id, business_id);
            SQL);

        foreach (['suppliers', 'supplier_prices', 'catalog_imports', 'purchase_orders', 'purchase_order_lines'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$table}_business_isolation ON {$table} USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid) WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        Schema::table('order_lines', function (Blueprint $table): void {
            $table->dropForeign(['purchase_order_line_id', 'business_id']);
        });

        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('catalog_imports');
        Schema::dropIfExists('supplier_prices');
        Schema::dropIfExists('suppliers');
    }
};
