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
        Schema::table('appointments', function (Blueprint $table): void {
            $table->index(['business_id', 'member_id', 'starts_at']);
        });

        Schema::table('schedule_blocks', function (Blueprint $table): void {
            $table->index(['business_id', 'member_id', 'starts_at']);
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->index(['business_id', 'attends_appointments']);
        });

        Schema::table('decant_bottles', function (Blueprint $table): void {
            $table->index(['business_id', 'opened_at', 'id']);
        });

        DB::statement('CREATE INDEX perfumes_business_id_is_active_family_index ON perfumes (business_id, is_active, lower(family))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX perfumes_business_id_is_active_family_index');

        Schema::table('decant_bottles', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'opened_at', 'id']);
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'attends_appointments']);
        });

        Schema::table('schedule_blocks', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'member_id', 'starts_at']);
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'member_id', 'starts_at']);
        });
    }
};
