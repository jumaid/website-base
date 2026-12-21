<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('website_data', function (Blueprint $table) {
            $table->id();
            $table->morphs('websiteable');
            $table->string('canonical_url')->nullable();
            $table->string('social_image_url')->nullable();
            $table->boolean('robots_noindex')->default(false);
            $table->boolean('robots_nofollow')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['websiteable_type', 'websiteable_id']);
            $table->index(['is_published', 'published_at']);
        });

        Schema::create('website_data_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_data_id')->constrained('website_data')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('page_title')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->text('excerpt')->nullable();
            $table->timestamps();

            $table->unique(['website_data_id', 'locale']);
            $table->index('locale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_data_translations');
        Schema::dropIfExists('website_data');
    }
};
