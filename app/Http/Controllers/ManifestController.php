<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use Illuminate\Http\JsonResponse;

/**
 * Web app manifests for the two installable PWAs: the website (opens on the home page) and the admin
 * (scoped to /management), both named after the business. Both share the root service worker `public/sw.js` for push.
 */
class ManifestController extends Controller
{
    public function storefront(): JsonResponse
    {
        return $this->manifest(
            id: '/',
            name: $this->businessName(),
            shortName: $this->businessName(),
            startUrl: '/',
            scope: '/',
            description: $this->businessName(),
        );
    }

    public function admin(): JsonResponse
    {
        return $this->manifest(
            id: '/management/',
            name: $this->businessName().' Admin',
            shortName: $this->businessName().' Admin',
            startUrl: '/management/dashboard',
            scope: '/management/',
            description: 'Run the business: website, customers and marketing.',
        );
    }

    private function manifest(string $id, string $name, string $shortName, string $startUrl, string $scope, string $description): JsonResponse
    {
        return response()->json([
            'id' => $id,
            'name' => $name,
            'short_name' => $shortName,
            'description' => $description,
            'start_url' => $startUrl,
            'scope' => $scope,
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#171717',
            'icons' => [
                ['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES);
    }

    private function businessName(): string
    {
        return (string) (rescue(fn () => BusinessSetting::query()->value('name'), report: false) ?: config('app.name'));
    }
}
