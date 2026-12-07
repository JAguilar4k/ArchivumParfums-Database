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
        Schema::create('waitlist_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('service_id');
            $table->uuid('customer_id');
            $table->date('date');
            $table->string('time_window', 20)->nullable();
            $table->uuid('member_id')->nullable();
            $table->string('status', 20)->default('waiting');
            $table->uuid('offered_appointment_id')->nullable();
            $table->timestampTz('offer_expires_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['id', 'business_id']);
            $table->unique(['business_id', 'offered_appointment_id']);
            $table->foreign(['service_id', 'business_id'])->references(['id', 'business_id'])->on('services');
            $table->foreign(['customer_id', 'business_id'])->references(['id', 'business_id'])->on('customers');
            $table->foreign(['member_id', 'business_id'])->references(['id', 'business_id'])->on('members');
            $table->foreign(['offered_appointment_id', 'business_id'])->references(['id', 'business_id'])->on('appointments');
            $table->index(['business_id', 'service_id', 'date', 'status', 'created_at'], 'waitlist_entries_queue_index');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE waitlist_entries
                ADD CONSTRAINT waitlist_entries_time_window_check CHECK (time_window IN ('morning', 'afternoon', 'night')),
                ADD CONSTRAINT waitlist_entries_status_check CHECK (status IN ('waiting', 'offered', 'accepted', 'expired', 'cancelled')),
                ADD CONSTRAINT waitlist_entries_offered_appointment_id_check CHECK (
                    (status NOT IN ('offered', 'accepted') OR (offered_appointment_id IS NOT NULL AND offer_expires_at IS NOT NULL))
                    AND (status NOT IN ('waiting', 'cancelled') OR (offered_appointment_id IS NULL AND offer_expires_at IS NULL))
                )
            SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX waitlist_entries_active_customer_service_date_unique
                ON waitlist_entries (business_id, customer_id, service_id, date)
                WHERE status IN ('waiting', 'offered')
            SQL);

        Schema::table('appointments', function (Blueprint $table): void {
            $table->uuid('waitlist_entry_id')->nullable();
            $table->foreign(['waitlist_entry_id', 'business_id'])->references(['id', 'business_id'])->on('waitlist_entries');
        });

        DB::statement('ALTER TABLE waitlist_entries ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE waitlist_entries FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY waitlist_entries_business_isolation ON waitlist_entries
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
            SQL);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropForeign(['waitlist_entry_id', 'business_id']);
            $table->dropColumn('waitlist_entry_id');
        });

        Schema::dropIfExists('waitlist_entries');
    }
};
