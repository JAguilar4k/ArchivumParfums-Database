<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF EXISTS (SELECT FROM pg_roles WHERE rolname = 'archivum_maintenance') THEN
                    GRANT SELECT ON orders, payments, refunds, decant_packs, appointments, waitlist_entries TO archivum_maintenance;
                END IF;
            END;
            $$;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF EXISTS (SELECT FROM pg_roles WHERE rolname = 'archivum_maintenance') THEN
                    REVOKE SELECT ON orders, payments, refunds, decant_packs, appointments, waitlist_entries FROM archivum_maintenance;
                END IF;
            END;
            $$;
            SQL);
    }
};
