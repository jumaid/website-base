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
        Schema::create('tax_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30);
            $table->string('name');
            $table->enum('sector', ['general', 'tourism', 'exempt']);
            $table->decimal('rate', 15, 4);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_inclusive')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('reference')->nullable();
            $table->timestamps();

            $table->index(['sector', 'effective_from']);
            $table->index(['code', 'effective_from']);
            $table->unique(['code', 'effective_from']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_codes');
    }
};
