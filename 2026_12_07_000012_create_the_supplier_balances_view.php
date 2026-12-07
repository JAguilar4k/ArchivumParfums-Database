<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add up, for each supplier, the orders that did not arrive yet, what the store paid and what it still owes for the
     * orders it sent (R43). A draft or a cancelled order counts in none of them.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE VIEW v_supplier_purchase_balances WITH (security_invoker = true) AS
            SELECT business_id, supplier_id,
                   count(*) FILTER (WHERE status IN ('sent', 'paid')) AS incoming_orders,
                   COALESCE(sum(paid) FILTER (WHERE status IN ('paid', 'received')), 0) AS paid,
                   COALESCE(sum(total_cost - paid) FILTER (WHERE status = 'sent'), 0) AS payable
              FROM purchase_orders
             WHERE status NOT IN ('draft', 'cancelled')
             GROUP BY business_id, supplier_id;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW v_supplier_purchase_balances');
    }
};
