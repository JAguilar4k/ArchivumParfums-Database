<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create the last summary of the reviews of each perfume. */
    public function up(): void
    {
        Schema::create('review_summaries', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('uuidv7()'));
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->uuid('perfume_id');
            $table->string('origin', 10);
            $table->jsonb('pros');
            $table->jsonb('cons');
            $table->string('tone', 10)->nullable();
            // The numbers of the reviews when the summary was written, so both always tell the same story.
            $table->integer('reviews_count');
            $table->decimal('average_rating', 3, 2);
            $table->jsonb('distribution');
            $table->timestampTz('generated_at');

            $table->unique(['business_id', 'perfume_id']);
            $table->foreign(['perfume_id', 'business_id'])->references(['id', 'business_id'])->on('perfumes')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE review_summaries ADD CONSTRAINT review_summaries_origin_check CHECK (origin IN ('ai', 'rules'))");
        DB::statement("ALTER TABLE review_summaries ADD CONSTRAINT review_summaries_tone_check CHECK (tone IN ('positive', 'mixed', 'negative') AND origin = 'ai' OR tone IS NULL AND origin = 'rules')");
        DB::statement('ALTER TABLE review_summaries ADD CONSTRAINT review_summaries_reviews_count_check CHECK (reviews_count > 0)');
        DB::statement('ALTER TABLE review_summaries ADD CONSTRAINT review_summaries_average_rating_check CHECK (average_rating BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE review_summaries ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE review_summaries FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY review_summaries_business_isolation ON review_summaries
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
            SQL);
    }

    /** Drop the table with its policy. */
    public function down(): void
    {
        Schema::dropIfExists('review_summaries');
    }
};
