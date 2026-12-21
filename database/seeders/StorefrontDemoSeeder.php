<?php

namespace Database\Seeders;

use App\Support\StorefrontCache;
use Database\Seeders\Storefront\StorefrontContentSeeder;
use Database\Seeders\Storefront\StorefrontNavigationSeeder;
use Database\Seeders\Storefront\StorefrontSettingsSeeder;
use Illuminate\Database\Seeder;

/**
 * Demo website for local testing: blog, CMS pages, homepage layout, menus, settings and a customer account. Safe to
 * re-run. Not part of DatabaseSeeder (production).
 *
 *   php artisan db:seed --class=StorefrontDemoSeeder
 */
class StorefrontDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ReferenceDataSeeder::class,
            StorefrontContentSeeder::class,
            StorefrontNavigationSeeder::class,
            StorefrontSettingsSeeder::class,
        ]);

        StorefrontCache::flush();
    }
}
