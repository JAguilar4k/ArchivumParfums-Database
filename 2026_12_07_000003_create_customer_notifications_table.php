<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep the notices that a customer reads in the app (#161), one for each type and reference even when its job runs
     * twice. The attempts also tell the channel, so the same notice goes once through each one, and both tables accept
     * the notices that #155, #162 and #163 send.
     */
    public function up(): void
    {
        Schema::create('customer_notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('customer_id');
            $table->string('notice_type', 40);
            $table->uuid('reference_id');
            $table->string('title', 150);
            $table->text('body');
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['id', 'business_id']);
            $table->unique(['business_id', 'notice_type', 'reference_id']);
            $table->foreign(['customer_id', 'business_id'])->references(['id', 'business_id'])->on('customers')->cascadeOnDelete();
            $table->index(['business_id', 'customer_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE customer_notifications
                ADD CONSTRAINT customer_notifications_notice_type_check CHECK (notice_type IN
                    ('order_placed', 'appointment_booked', 'appointment_reminder_first', 'appointment_reminder_second', 'order_ready', 'waitlist_offer', 'payment_succeeded')),
                ENABLE ROW LEVEL SECURITY,
                FORCE ROW LEVEL SECURITY;
            CREATE POLICY customer_notifications_business_isolation ON customer_notifications
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid);

            ALTER TABLE customer_notice_attempts
                ADD COLUMN channel varchar(16) NOT NULL DEFAULT 'whatsapp',
                ADD CONSTRAINT customer_notice_attempts_channel_check CHECK (channel IN ('whatsapp', 'mail')),
                DROP CONSTRAINT customer_notice_attempts_business_id_notice_type_reference_id_unique,
                ADD CONSTRAINT customer_notice_attempts_channel_unique UNIQUE (business_id, notice_type, reference_id, channel),
                DROP CONSTRAINT customer_notice_attempts_notice_type_check,
                ADD CONSTRAINT customer_notice_attempts_notice_type_check CHECK (notice_type IN
                    ('order_placed', 'appointment_booked', 'appointment_reminder_first', 'appointment_reminder_second', 'order_ready', 'waitlist_offer', 'payment_succeeded'));
            SQL);
    }

    /** The attempts of other channels and types have no place in the previous table: they are left out. */
    public function down(): void
    {
        Schema::dropIfExists('customer_notifications');

        DB::unprepared(<<<'SQL'
            ALTER TABLE customer_notice_attempts NO FORCE ROW LEVEL SECURITY;
            DELETE FROM customer_notice_attempts WHERE channel <> 'whatsapp' OR notice_type NOT IN ('order_placed', 'appointment_booked');
            ALTER TABLE customer_notice_attempts FORCE ROW LEVEL SECURITY;
            ALTER TABLE customer_notice_attempts
                DROP CONSTRAINT customer_notice_attempts_notice_type_check,
                ADD CONSTRAINT customer_notice_attempts_notice_type_check CHECK (notice_type IN ('order_placed', 'appointment_booked')),
                DROP CONSTRAINT customer_notice_attempts_channel_unique,
                ADD CONSTRAINT customer_notice_attempts_business_id_notice_type_reference_id_unique UNIQUE (business_id, notice_type, reference_id),
                DROP COLUMN channel;
            SQL);
    }
};
