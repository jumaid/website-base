<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceDataSeeder extends Seeder
{
    /**
     * Languages, currencies, exchange rates, tax codes and payment methods.
     */
    public function run(): void
    {
        DB::table('languages')->upsert([
            [
                'code' => 'en',
                'name' => 'English',
                'native_name' => 'English',
                'is_rtl' => false,
                'is_active' => true,
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['code'], ['name', 'native_name', 'is_rtl', 'is_active', 'is_default', 'updated_at']);

        DB::table('currencies')->upsert([
            [
                'code' => 'MVR',
                'name' => 'Maldivian Rufiyaa',
                'symbol' => 'MVR',
                'decimal_places' => 2,
                'is_base' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'USD',
                'name' => 'US Dollar',
                'symbol' => '$',
                'decimal_places' => 2,
                'is_base' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['code'], ['name', 'symbol', 'decimal_places', 'is_base', 'is_active', 'updated_at']);

        DB::table('exchange_rates')->upsert([
            [
                'from_currency' => 'USD',
                'to_currency' => 'MVR',
                'rate' => '15.4200',
                'rate_date' => now()->toDateString(),
                'source' => 'seed-default',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'from_currency' => 'MVR',
                'to_currency' => 'USD',
                'rate' => '0.0649',
                'rate_date' => now()->toDateString(),
                'source' => 'seed-default',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['from_currency', 'to_currency', 'rate_date'], ['rate', 'source', 'updated_at']);

        DB::table('tax_codes')->upsert([
            [
                'code' => 'GST-GEN',
                'name' => 'General Sector GST 6%',
                'sector' => 'general',
                'rate' => '6.0000',
                'effective_from' => '2011-10-02',
                'effective_to' => '2022-12-31',
                'is_inclusive' => false,
                'is_active' => false,
                'reference' => 'MIRA historical GGST rate',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'GST-GEN',
                'name' => 'General Sector GST 8%',
                'sector' => 'general',
                'rate' => '8.0000',
                'effective_from' => '2023-01-01',
                'effective_to' => null,
                'is_inclusive' => false,
                'is_active' => true,
                'reference' => 'MIRA GGST rate (current)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'GST-TRS',
                'name' => 'Tourism GST 12%',
                'sector' => 'tourism',
                'rate' => '12.0000',
                'effective_from' => '2011-01-01',
                'effective_to' => '2014-10-31',
                'is_inclusive' => false,
                'is_active' => false,
                'reference' => 'MIRA historical TGST rate',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'GST-TRS',
                'name' => 'Tourism GST 16%',
                'sector' => 'tourism',
                'rate' => '16.0000',
                'effective_from' => '2014-11-01',
                'effective_to' => '2025-06-30',
                'is_inclusive' => false,
                'is_active' => false,
                'reference' => 'MIRA historical TGST rate',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'GST-TRS',
                'name' => 'Tourism GST 17%',
                'sector' => 'tourism',
                'rate' => '17.0000',
                'effective_from' => '2025-07-01',
                'effective_to' => null,
                'is_inclusive' => false,
                'is_active' => true,
                'reference' => 'MIRA TGST rate (current)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'EXEMPT',
                'name' => 'Exempt Supplies',
                'sector' => 'exempt',
                'rate' => '0.0000',
                'effective_from' => '2011-01-01',
                'effective_to' => null,
                'is_inclusive' => false,
                'is_active' => true,
                'reference' => 'Default exempt code',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['code', 'effective_from'], ['name', 'sector', 'rate', 'effective_to', 'is_inclusive', 'is_active', 'reference', 'updated_at']);

        DB::table('payment_methods')->upsert([
            [
                'code' => 'CASH',
                'name' => 'Cash',
                'method_type' => 'cash',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'BANK_TRANSFER',
                'name' => 'Bank Transfer',
                'method_type' => 'bank_transfer',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'CARD',
                'name' => 'Card',
                'method_type' => 'card',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['code'], ['name', 'method_type', 'is_active', 'updated_at']);
    }
}
