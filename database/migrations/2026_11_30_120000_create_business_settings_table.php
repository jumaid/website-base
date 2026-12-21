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
        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->string('country_code', 2)->default('MV');
            $table->string('invoice_prefix', 20)->default('INV');
            $table->text('invoice_footer')->nullable();
            $table->string('tax_identification_number', 40)->nullable();
            $table->string('timezone')->default('Indian/Maldives');
            $table->string('date_format', 30)->default('Y-m-d');
            $table->string('number_format', 30)->default('1,234.56');
            $table->string('default_currency_code', 3)->default('MVR');
            $table->json('data_retention_policies')->nullable();
            $table->boolean('retain_data_indefinitely')->default(true);
            $table->boolean('google_translate_enabled')->default(false);
            $table->text('google_translate_api_key')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
