<?php

namespace Database\Seeders\Storefront;

use App\Models\Customer;
use App\Models\StorefrontSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo website settings (announcement bar, contact and social links, footer text) and a website customer account.
 * Settings that already have a value are left alone.
 */
class StorefrontSettingsSeeder extends Seeder
{
    public const string CUSTOMER_EMAIL = 'customer@example.com';

    public const string CUSTOMER_PASSWORD = 'password';

    public function run(): void
    {
        $this->seedSettings();
        $this->seedCustomer();
    }

    private function seedSettings(): void
    {
        $settings = StorefrontSetting::query()->first() ?? new StorefrontSetting([
            'announcement_enabled' => true,
            'header_sticky' => true,
        ]);

        $defaults = [
            'contact_email' => 'hello@example.com',
            'contact_phone' => '+960 777 0000',
            'whatsapp_number' => '+9607770000',
            'instagram_url' => 'https://www.instagram.com/',
            'facebook_url' => 'https://www.facebook.com/',
            'tiktok_url' => 'https://www.tiktok.com/',
        ];

        foreach ($defaults as $field => $value) {
            if (blank($settings->getAttribute($field))) {
                $settings->setAttribute($field, $value);
            }
        }

        $settings->save();

        $translation = $settings->translations()->firstOrNew(['locale' => 'en']);

        $translationDefaults = [
            'announcement_text' => 'Welcome to our new website',
            'footer_about' => 'A short sentence about your business.',
        ];

        foreach ($translationDefaults as $field => $value) {
            if (blank($translation->getAttribute($field))) {
                $translation->setAttribute($field, $value);
            }
        }

        $translation->save();
    }

    private function seedCustomer(): void
    {
        $user = User::query()->updateOrCreate(['email' => self::CUSTOMER_EMAIL], [
            'name' => 'Aishath Test Customer',
            'password' => self::CUSTOMER_PASSWORD,
            'is_backend_user' => false,
            'is_active' => true,
        ]);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $customer = Customer::query()->updateOrCreate(['user_id' => $user->id], [
            'type' => 'individual',
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '+960 999 0000',
            'country' => 'MV',
        ]);

        $customer->addresses()->updateOrCreate(['label' => 'Home'], [
            'recipient_name' => $user->name,
            'phone' => '+960 999 0000',
            'country' => 'MV',
            'state' => 'Kaafu',
            'city' => 'Malé',
            'address_line_1' => 'H. Blue Lagoon, 3rd floor',
            'address_line_2' => 'Majeedhee Magu',
            'postal_code' => '20026',
            'is_default_billing' => true,
            'is_default_shipping' => true,
        ]);
    }
}
