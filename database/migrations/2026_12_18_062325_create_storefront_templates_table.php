<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Website-builder layouts of the fixed templates (blog, article); page layouts live on `pages`.
     */
    public function up(): void
    {
        Schema::create('storefront_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('draft_layout')->nullable();
            $table->json('published_layout')->nullable();
            $table->timestamp('layout_publish_at')->nullable();
            $table->timestamp('layout_published_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storefront_templates');
    }
};
