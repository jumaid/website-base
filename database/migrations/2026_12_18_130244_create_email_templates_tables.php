<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable, multilingual transactional email templates (§3.6). Template keys and placeholders are defined in code
 * (`EmailTemplateRegistry`); staff edit the subject and body per language.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('email_template_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_template_id')->constrained('email_templates')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('locale', 10);
            $table->string('subject');
            $table->longText('body')->nullable();
            $table->timestamps();

            $table->unique(['email_template_id', 'locale']);
            $table->index('locale');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_template_translations');
        Schema::dropIfExists('email_templates');
    }
};
