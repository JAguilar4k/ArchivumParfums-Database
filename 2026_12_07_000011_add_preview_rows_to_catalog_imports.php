<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_imports', function (Blueprint $table): void {
            $table->jsonb('preview_rows')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_imports', function (Blueprint $table): void {
            $table->dropColumn('preview_rows');
        });
    }
};
