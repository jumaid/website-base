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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('type', 30)->default('individual');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('country', 2)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('consent_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'name']);
            $table->index(['email']);
            $table->index(['phone']);
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('label', 100)->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('country', 2)->nullable();
            $table->string('state')->nullable();
            $table->string('city')->nullable();
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('postal_code')->nullable();
            $table->boolean('is_default_billing')->default(false);
            $table->boolean('is_default_shipping')->default(false);
            $table->timestamps();

            $table->index(['customer_id', 'is_default_billing']);
            $table->index(['customer_id', 'is_default_shipping']);
        });

        Schema::create('customer_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('consent_type', 80);
            $table->boolean('consent_given')->default(true);
            $table->dateTime('consented_at');
            $table->dateTime('expires_at')->nullable();
            $table->string('source', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'consent_type']);
            $table->index(['customer_id', 'consented_at']);
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->text('note');
            $table->dateTime('noted_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'noted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('customer_consents');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
    }
};
