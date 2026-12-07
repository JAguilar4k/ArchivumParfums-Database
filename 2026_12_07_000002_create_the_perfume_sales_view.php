<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add up the bottles and the decants that each store sold of each perfume by local day of the order (#140). Only
     * the orders that were paid count, without the lines that the store could not deliver. A decant of a pack counts
     * too: its perfume leaves the bottle like any other.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE VIEW v_perfume_sales WITH (security_invoker = true) AS
            SELECT l.business_id, v.perfume_id, (o.created_at AT TIME ZONE b.timezone)::date AS day,
                   sum(CASE WHEN l.kind = 'bottle' THEN l.quantity ELSE 0 END) AS bottles,
                   sum(CASE WHEN l.kind = 'decant' THEN l.quantity ELSE 0 END) AS decants,
                   sum(CASE WHEN l.kind = 'decant' THEN l.quantity * l.ml ELSE 0 END) AS decant_ml
              FROM order_lines l
              JOIN orders o ON o.id = l.order_id AND o.business_id = l.business_id
              JOIN businesses b ON b.id = l.business_id
              LEFT JOIN decant_bottles d ON d.id = l.decant_bottle_id AND d.business_id = l.business_id
              JOIN perfume_variants v ON v.id = COALESCE(d.perfume_variant_id, l.perfume_variant_id) AND v.business_id = l.business_id
             WHERE o.status IN ('confirmed', 'ordered', 'ready', 'delivered')
               AND l.status NOT IN ('unavailable', 'released')
             GROUP BY l.business_id, v.perfume_id, (o.created_at AT TIME ZONE b.timezone)::date;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW v_perfume_sales');
    }
};
