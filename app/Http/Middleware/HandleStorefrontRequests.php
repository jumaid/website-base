<?php

namespace App\Http\Middleware;

use App\Models\Language;
use App\Services\Storefront\StorefrontShell;
use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the storefront language: the default language for root URLs, otherwise the `{locale}` route prefix
 * (an inactive or unknown code is a 404). A GET to the default language's prefix (`/en/...`) is 301-redirected to the
 * root URL. The `locale` route parameter is forgotten so controllers read the language from `App::getLocale()`. Also
 * shares the storefront shell (navigation, settings, locales, currencies, UI strings) with every storefront page.
 */
class HandleStorefrontRequests
{
    public function __construct(private readonly StorefrontShell $shell) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $requested = $route instanceof Route ? $route->parameter('locale') : null;
        $defaultCode = Locales::defaultCode();

        if (is_string($requested)) {
            $route->forgetParameter('locale');

            if ($requested === $defaultCode && ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
                return redirect()->to($this->rootUrl($request, $requested), 301);
            }
        }

        $language = $this->language(is_string($requested) ? $requested : $defaultCode, is_string($requested));

        App::setLocale((string) $language->code);
        $request->attributes->set('storefront_language', $language);

        Inertia::share('storefront', fn (): array => $this->shell->payload($request, $language));

        return $next($request);
    }

    /**
     * The active language for the code. The site root never 404s: before any languages are configured it falls back
     * to an unsaved English language.
     */
    private function language(string $code, bool $isPrefixed): Language
    {
        $language = Language::query()
            ->where('is_active', true)
            ->where('code', $code)
            ->first();

        if ($language !== null) {
            return $language;
        }

        if ($isPrefixed) {
            abort(404);
        }

        return new Language(['code' => $code, 'name' => 'English', 'native_name' => 'English', 'is_rtl' => false, 'is_default' => true]);
    }

    /**
     * `/en/blog?page=2` → `/blog?page=2`.
     */
    private function rootUrl(Request $request, string $locale): string
    {
        $path = substr($request->path(), strlen($locale));
        $query = $request->getQueryString();

        return url($path === '' ? '/' : $path).($query === null ? '' : '?'.$query);
    }
}
