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
        Schema::create('storefront_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('announcement_enabled')->default(false);
            $table->string('logo_url', 2048)->nullable();
            $table->boolean('header_sticky')->default(true);
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('whatsapp_number', 50)->nullable();
            $table->string('instagram_url', 2048)->nullable();
            $table->string('facebook_url', 2048)->nullable();
            $table->string('tiktok_url', 2048)->nullable();
            $table->timestamps();
        });

        Schema::create('storefront_setting_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('storefront_setting_id')->constrained('storefront_settings')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('announcement_text')->nullable();
            $table->text('footer_about')->nullable();
            $table->timestamps();

            $table->unique(['storefront_setting_id', 'locale'], 'storefront_setting_locale_unique');
            $table->index('locale');
        });

        Schema::create('navigation_items', function (Blueprint $table): void {
            $table->id();
            $table->string('menu', 20);
            $table->string('label');
            $table->string('link_type', 30);
            $table->string('url', 2048)->nullable();
            $table->unsignedBigInteger('linkable_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['menu', 'is_active', 'sort_order']);
        });

        Schema::create('navigation_item_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('navigation_item_id')->constrained('navigation_items')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('label');
            $table->timestamps();

            $table->unique(['navigation_item_id', 'locale']);
            $table->index('locale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('navigation_item_translations');
        Schema::dropIfExists('navigation_items');
        Schema::dropIfExists('storefront_setting_translations');
        Schema::dropIfExists('storefront_settings');
    }
};
