<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create what the customers think of the perfumes they tried in an appointment or received in an order. */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('customer_id');
            $table->uuid('perfume_id');
            $table->uuid('appointment_id')->nullable();
            $table->uuid('order_id')->nullable();
            $table->smallInteger('rating');
            $table->text('text');
            $table->timestampTz('created_at')->useCurrent();

            // One review per perfume and visit. A null never repeats, so each key only binds its own kind of visit.
            $table->unique(['business_id', 'appointment_id', 'perfume_id']);
            $table->unique(['business_id', 'order_id', 'perfume_id']);
            $table->index(['business_id', 'perfume_id', 'created_at']);
            $table->index(['business_id', 'customer_id']);
            $table->foreign(['customer_id', 'business_id'])->references(['id', 'business_id'])->on('customers')->cascadeOnDelete();
            $table->foreign(['perfume_id', 'business_id'])->references(['id', 'business_id'])->on('perfumes');
            $table->foreign(['appointment_id', 'business_id'])->references(['id', 'business_id'])->on('appointments')->cascadeOnDelete();
            $table->foreign(['order_id', 'business_id'])->references(['id', 'business_id'])->on('orders')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_source_check CHECK (num_nonnulls(appointment_id, order_id) = 1)');
        DB::statement("ALTER TABLE reviews ADD CONSTRAINT reviews_text_check CHECK (btrim(text) <> '' AND char_length(text) <= 1000)");
        DB::statement('ALTER TABLE reviews ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE reviews FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY reviews_business_isolation ON reviews
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
            SQL);
    }

    /** Drop the table with its policy. */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
