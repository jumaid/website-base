<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Storefront\StorefrontLayoutRenderer;
use App\Services\Storefront\StorefrontTemplateData;
use App\Support\StorefrontUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Homepage and CMS pages, rendered from their published website-builder layouts.
 */
class StorefrontController extends Controller
{
    public function __construct(
        private readonly StorefrontLayoutRenderer $renderer,
        private readonly StorefrontTemplateData $data,
    ) {}

    public function home(): Response
    {
        $locale = App::getLocale();

        $page = Page::homepage();

        return Inertia::render('website/Home', [
            'pageItem' => $page === null ? null : $this->data->page($page, $locale),
            'sections' => $page === null ? [] : $this->renderer->publishedPage($page, $locale),
        ]);
    }

    public function page(string $slug): Response|RedirectResponse
    {
        $locale = App::getLocale();

        $page = Page::query()
            ->where('slug', $slug)
            ->publiclyVisible()
            ->firstOrFail();

        if ($page->isHomepage()) {
            return StorefrontUrl::redirect('website.home', ['locale' => $locale], 301);
        }

        return Inertia::render('website/PageShow', [
            'pageItem' => $this->data->page($page, $locale),
            'sections' => $this->renderer->publishedPage($page, $locale),
        ]);
    }
}
