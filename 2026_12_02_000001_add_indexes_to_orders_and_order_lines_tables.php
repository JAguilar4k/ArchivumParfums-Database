<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Index order_lines by (business_id, order_id) so reading or cascading deletes on an order avoid sequential scans,
     * and index orders by (business_id, created_at DESC, id DESC) for paginated owner listings (#363).
     */
    public function up(): void
    {
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS order_lines_business_id_order_id_index ON order_lines (business_id, order_id)');
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS orders_business_id_created_at_id_index ON orders (business_id, created_at DESC, id DESC)');
    }

    /** Remove the indexes. */
    public function down(): void
    {
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS orders_business_id_created_at_id_index');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS order_lines_business_id_order_id_index');
    }
};
