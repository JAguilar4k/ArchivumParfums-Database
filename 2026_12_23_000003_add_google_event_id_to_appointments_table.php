<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keep the event of each appointment in the Google Calendar of the person who attends it; null while it has none. */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('google_event_id', 64)->nullable();
        });
    }

    /** Drop the event; the appointments stay. */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('google_event_id');
        });
    }
};
