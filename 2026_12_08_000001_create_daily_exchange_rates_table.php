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
        Schema::create('daily_exchange_rates', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->date('date')->unique();
            $table->decimal('sell', 15, 6);
            $table->decimal('buy', 15, 6);
            $table->string('source', 32);
            $table->timestampTz('fetched_at')->useCurrent();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE daily_exchange_rates
                ADD CONSTRAINT daily_exchange_rates_sell_check CHECK (sell BETWEEN 0.000001 AND 999999999.999999),
                ADD CONSTRAINT daily_exchange_rates_buy_check CHECK (buy BETWEEN 0.000001 AND 999999999.999999),
                ADD CONSTRAINT daily_exchange_rates_source_check CHECK (btrim(source) <> '')
            SQL);

        $name = config('database.connections.pgsql.username');
        $role = '"'.str_replace('"', '""', is_string($name) ? $name : '').'"';

        DB::statement("REVOKE UPDATE, DELETE ON daily_exchange_rates FROM {$role}");
        DB::statement("GRANT SELECT, INSERT ON daily_exchange_rates TO {$role}");
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_exchange_rates');
    }
};
