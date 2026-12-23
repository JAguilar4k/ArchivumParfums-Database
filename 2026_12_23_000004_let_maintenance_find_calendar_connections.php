<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Let the scheduled task find the connected calendars of every business. The grant names its columns, so the role
     * that skips the row-level policies never reads the tokens.
     */
    public function up(): void
    {
        $this->onMaintenance('GRANT SELECT (business_id, member_id, reconnect_required_at) ON calendar_connections TO');
    }

    /** Take the permission back. */
    public function down(): void
    {
        $this->onMaintenance('REVOKE SELECT (business_id, member_id, reconnect_required_at) ON calendar_connections FROM');
    }

    /** Run the statement when the installation has the maintenance role. */
    private function onMaintenance(string $statement): void
    {
        DB::statement(<<<SQL
            DO \$\$
            BEGIN
                IF EXISTS (SELECT FROM pg_roles WHERE rolname = 'archivum_maintenance') THEN
                    {$statement} archivum_maintenance;
                END IF;
            END;
            \$\$;
            SQL);
    }
};
