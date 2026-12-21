<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('system_key', 40)->nullable()->unique();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->json('draft_layout')->nullable();
            $table->json('published_layout')->nullable();
            $table->timestamp('layout_publish_at')->nullable();
            $table->timestamp('layout_published_at')->nullable();
            $table->string('status', 32)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });

        Schema::create('page_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->timestamps();

            $table->unique(['page_id', 'locale']);
            $table->index('locale');
        });

        Schema::create('content_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('content_category_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_category_id')->constrained('content_categories')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['content_category_id', 'locale']);
            $table->index('locale');
        });

        Schema::create('content_tags', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('content_tag_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_tag_id')->constrained('content_tags')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('name');
            $table->timestamps();

            $table->unique(['content_tag_id', 'locale']);
            $table->index('locale');
        });

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('article_type', 32)->default('article');
            $table->foreignId('content_category_id')->nullable()->constrained('content_categories')->nullOnDelete()->cascadeOnUpdate();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('video_url', 2048)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 32)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['article_type', 'status']);
        });

        Schema::create('article_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->timestamps();

            $table->unique(['article_id', 'locale']);
            $table->index('locale');
        });

        Schema::create('article_content_tag', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('content_tag_id')->constrained('content_tags')->cascadeOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->unique(['article_id', 'content_tag_id']);
        });

        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->nullableMorphs('attachable');
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('name')->nullable()->index();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('alt')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['attachable_type', 'attachable_id', 'sort_order']);
        });

        Schema::create('content_versions', function (Blueprint $table): void {
            $table->id();
            $table->morphs('contentable');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->unsignedInteger('version_number');
            $table->string('status', 32)->default('draft');
            $table->json('snapshot');
            $table->text('change_notes')->nullable();
            $table->timestamps();

            $table->index(['contentable_type', 'contentable_id', 'version_number'], 'content_versions_lookup_idx');
        });

        /* The homepage is a system page: it always exists and cannot be deleted. */
        $defaultLocale = DB::table('languages')->where('is_default', true)->value('code') ?? 'en';
        $now = now();

        $homeId = DB::table('pages')->insertGetId([
            'slug' => 'home',
            'system_key' => 'home',
            'title' => 'Home',
            'status' => 'published',
            'published_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('page_translations')->insert([
            'page_id' => $homeId,
            'locale' => $defaultLocale,
            'title' => 'Home',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_versions');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('article_content_tag');
        Schema::dropIfExists('article_translations');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('content_tag_translations');
        Schema::dropIfExists('content_tags');
        Schema::dropIfExists('content_category_translations');
        Schema::dropIfExists('content_categories');
        Schema::dropIfExists('page_translations');
        Schema::dropIfExists('pages');
    }
};
