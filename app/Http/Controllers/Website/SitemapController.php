<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\Storefront\StorefrontSitemap;
use Illuminate\Http\Response;

/**
 * Locale-aware XML sitemap with hreflang alternates (WEB-011, CMS-007).
 */
class SitemapController extends Controller
{
    public function __invoke(StorefrontSitemap $sitemap): Response
    {
        return response($sitemap->xml(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
