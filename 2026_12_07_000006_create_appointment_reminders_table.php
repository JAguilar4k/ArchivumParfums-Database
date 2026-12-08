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
        Schema::create('appointment_reminders', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->uuid('business_id');
            $table->uuid('appointment_id');
            $table->string('type', 6);
            $table->timestampTz('send_at');
            $table->timestampTz('send_until');
            $table->timestampTz('sent_at')->nullable();
            $table->unique(['business_id', 'appointment_id', 'type']);
            $table->foreign(['appointment_id', 'business_id'], 'appointment_reminders_appointment_foreign')
                ->references(['id', 'business_id'])->on('appointments')->cascadeOnDelete();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE appointment_reminders
                ADD CONSTRAINT appointment_reminders_type_check CHECK (type IN ('first', 'second')),
                ENABLE ROW LEVEL SECURITY,
                FORCE ROW LEVEL SECURITY;
            CREATE POLICY appointment_reminders_business_isolation ON appointment_reminders
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid);
            CREATE INDEX appointment_reminders_due_idx ON appointment_reminders (send_at, id) WHERE sent_at IS NULL;

            DO $$
            BEGIN
                IF EXISTS (SELECT FROM pg_roles WHERE rolname = 'archivum_maintenance') THEN
                    GRANT SELECT ON appointment_reminders TO archivum_maintenance;
                END IF;
            END;
            $$;
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reminders');
    }
};
