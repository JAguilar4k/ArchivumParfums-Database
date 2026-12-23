<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create the connection of each person who attends appointments with their own Google Calendar. */
    public function up(): void
    {
        Schema::create('calendar_connections', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('member_id');
            // Text, because both tokens are stored encrypted by the application.
            $table->text('access_token');
            $table->text('refresh_token');
            $table->timestampTz('access_token_expires_at');
            $table->timestampTz('connected_at');
            // Set once Google rejects the refresh token: only the person can connect again.
            $table->timestampTz('reconnect_required_at')->nullable();
            $table->timestampsTz();

            $table->unique(['business_id', 'member_id']);
            $table->foreign(['member_id', 'business_id'])->references(['id', 'business_id'])->on('members')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE calendar_connections ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE calendar_connections FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY calendar_connections_business_isolation ON calendar_connections
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
            SQL);
    }

    /** Drop the table with its policy. */
    public function down(): void
    {
        Schema::dropIfExists('calendar_connections');
    }
};
