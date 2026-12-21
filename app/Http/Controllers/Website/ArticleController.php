<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\Storefront\StorefrontLayoutRenderer;
use App\Services\Storefront\StorefrontTemplateData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Blog listing and article detail (blog posts, tutorials, videos, stories), laid out by the blog/article templates.
 */
class ArticleController extends Controller
{
    public function __construct(
        private readonly StorefrontLayoutRenderer $renderer,
        private readonly StorefrontTemplateData $data,
    ) {}

    public function index(Request $request): Response
    {
        $locale = App::getLocale();

        $template = $this->renderer->publishedTemplate('blog', $locale);

        return Inertia::render('website/Articles/Index', [
            'template' => $template,
            ...$this->data->blog($request, $template, $locale),
        ]);
    }

    public function show(string $slug): Response
    {
        $locale = App::getLocale();

        $template = $this->renderer->publishedTemplate('article', $locale);

        return Inertia::render('website/Articles/Show', [
            'template' => $template,
            ...($this->data->article($slug, $template, $locale) ?? abort(404)),
        ]);
    }
}
