<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add up what each store collected and refunded by local day and gateway (#139). payments and refunds keep the
     * moment they were confirmed, which a trigger fills in once, because their updated_at changes again with a later
     * refund. The rows confirmed before this change take their updated_at, the closest moment there is. Row security is
     * lifted for the owner of the tables only while those are filled in, inside the transaction of this migration.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE payments ADD COLUMN confirmed_at timestamptz;
            ALTER TABLE refunds ADD COLUMN confirmed_at timestamptz;

            ALTER TABLE payments NO FORCE ROW LEVEL SECURITY;
            ALTER TABLE refunds NO FORCE ROW LEVEL SECURITY;
            UPDATE payments SET confirmed_at = updated_at WHERE status IN ('succeeded', 'partially_refunded', 'refunded');
            UPDATE refunds SET confirmed_at = updated_at WHERE status = 'succeeded';
            ALTER TABLE refunds FORCE ROW LEVEL SECURITY;
            ALTER TABLE payments FORCE ROW LEVEL SECURITY;

            DROP FUNCTION IF EXISTS fn_keep_confirmed_at();
            CREATE FUNCTION fn_keep_confirmed_at()
                RETURNS trigger
                LANGUAGE plpgsql
                SET search_path = ''
            AS $$
            BEGIN
                IF NEW.confirmed_at IS NULL AND NEW.status IN ('succeeded', 'partially_refunded', 'refunded') THEN
                    NEW.confirmed_at := now();
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER trg_payments_confirmed_at BEFORE INSERT OR UPDATE ON payments
                FOR EACH ROW EXECUTE FUNCTION fn_keep_confirmed_at();
            CREATE TRIGGER trg_refunds_confirmed_at BEFORE INSERT OR UPDATE ON refunds
                FOR EACH ROW EXECUTE FUNCTION fn_keep_confirmed_at();

            -- A payment that was refunded later was still collected on its day; the refund takes its amount away on the
            -- day it was confirmed. Both amounts are in colones, also with PayPal.
            CREATE VIEW v_daily_revenue WITH (security_invoker = true) AS
            SELECT movements.business_id, movements.day, movements.gateway,
                   sum(movements.collected) AS collected, sum(movements.refunded) AS refunded
              FROM (
                    SELECT p.business_id, (p.confirmed_at AT TIME ZONE b.timezone)::date AS day, p.gateway, p.amount AS collected, 0 AS refunded
                      FROM payments p
                      JOIN businesses b ON b.id = p.business_id
                     WHERE p.status IN ('succeeded', 'partially_refunded', 'refunded')
                     UNION ALL
                    SELECT r.business_id, (r.confirmed_at AT TIME ZONE b.timezone)::date, p.gateway, 0, r.amount
                      FROM refunds r
                      JOIN payments p ON p.id = r.payment_id AND p.business_id = r.business_id
                      JOIN businesses b ON b.id = r.business_id
                     WHERE r.status = 'succeeded'
                   ) AS movements
             GROUP BY movements.business_id, movements.day, movements.gateway;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP VIEW v_daily_revenue;
            DROP TRIGGER trg_refunds_confirmed_at ON refunds;
            DROP TRIGGER trg_payments_confirmed_at ON payments;
            DROP FUNCTION fn_keep_confirmed_at();
            ALTER TABLE refunds DROP COLUMN confirmed_at;
            ALTER TABLE payments DROP COLUMN confirmed_at;
            SQL);
    }
};
