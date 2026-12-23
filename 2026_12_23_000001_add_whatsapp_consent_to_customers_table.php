<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keep when a customer agreed to receive the notices of a business by WhatsApp; without a date nothing is sent. */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->timestampTz('whatsapp_consent_at')->nullable();
        });

        // The consent is for one number: without a phone there is nothing to agree to.
        DB::statement(<<<'SQL'
            ALTER TABLE customers
                ADD CONSTRAINT customers_whatsapp_consent_at_check CHECK (whatsapp_consent_at IS NULL OR phone IS NOT NULL)
            SQL);
    }

    /** Drop the column and, with it, its check. */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('whatsapp_consent_at');
        });
    }
};
