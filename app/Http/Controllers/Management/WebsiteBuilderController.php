<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\WebsiteBuilderLayoutRequest;
use App\Http\Requests\Management\WebsiteBuilderPreviewRequest;
use App\Http\Requests\Management\WebsiteBuilderPublishRequest;
use App\Http\Requests\Management\WebsiteBuilderScheduleRequest;
use App\Models\ContentVersion;
use App\Models\Language;
use App\Models\Page;
use App\Models\StorefrontTemplate;
use App\Services\Storefront\StorefrontPreview;
use App\Services\Storefront\StorefrontShell;
use App\Services\WebsiteBuilderService;
use App\Support\Locales;
use App\Support\WebsiteBuilder\BuilderPayload;
use App\Support\WebsiteBuilder\TemplateRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Shopify-style website builder: free-form page layouts (homepage, CMS pages) and fixed-slot storefront templates,
 * with live preview, drafts, publishing/scheduling and version history.
 */
class WebsiteBuilderController extends Controller
{
    public function __construct(
        private readonly WebsiteBuilderService $builder,
        private readonly BuilderPayload $payload,
        private readonly StorefrontPreview $preview,
        private readonly StorefrontShell $shell,
    ) {}

    public function templates(): Response
    {
        return Inertia::render('management/WebsiteBuilder/Templates', [
            'templates' => $this->payload->templates(),
            'homepage_id' => Page::homepage()?->id,
        ]);
    }

    public function homepage(): RedirectResponse
    {
        $homepage = Page::homepage() ?? abort(404);

        return to_route('website-builder.edit', ['targetType' => 'page', 'target' => $homepage->id]);
    }

    public function edit(Request $request, string $targetType, string $target): Response
    {
        return Inertia::render('management/WebsiteBuilder/Editor', $this->payload->editor($this->owner($targetType, $target), $request->user()));
    }

    public function saveDraft(WebsiteBuilderLayoutRequest $request, string $targetType, string $target): RedirectResponse
    {
        $this->builder->saveDraft($this->owner($targetType, $target), $request->input('layout'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved.')]);

        return back();
    }

    public function publish(WebsiteBuilderPublishRequest $request, string $targetType, string $target): RedirectResponse
    {
        $this->builder->publish(
            $this->owner($targetType, $target),
            $request->user(),
            $request->input('layout'),
            $request->validated('notes'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Published. The change is live on the website.')]);

        return back();
    }

    public function schedule(WebsiteBuilderScheduleRequest $request, string $targetType, string $target): RedirectResponse
    {
        $owner = $this->owner($targetType, $target);

        if ($request->has('layout')) {
            $this->builder->saveDraft($owner, $request->input('layout'));
        }

        $this->builder->schedule($owner, CarbonImmutable::parse((string) $request->validated('publish_at')));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft scheduled for publishing.')]);

        return back();
    }

    public function cancelSchedule(WebsiteBuilderPublishRequest $request, string $targetType, string $target): RedirectResponse
    {
        $this->builder->cancelSchedule($this->owner($targetType, $target));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Scheduled publish cancelled.')]);

        return back();
    }

    public function discard(WebsiteBuilderLayoutRequest $request, string $targetType, string $target): RedirectResponse
    {
        $this->builder->discardDraft($this->owner($targetType, $target));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft discarded.')]);

        return back();
    }

    public function restore(WebsiteBuilderLayoutRequest $request, string $targetType, string $target, ContentVersion $version): RedirectResponse
    {
        $owner = $this->owner($targetType, $target);

        if ($version->contentable_type !== $owner->getMorphClass()
            || (string) $version->contentable_id !== (string) $owner->getKey()
            || $version->status !== WebsiteBuilderService::VERSION_STATUS) {
            abort(404);
        }

        $this->builder->restore($owner, $version);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Version :number loaded into the draft. Publish it to make it live.', ['number' => $version->version_number])]);

        return back();
    }

    /**
     * Draft preview rendered with the real storefront pages (authenticated, never indexed).
     */
    public function preview(WebsiteBuilderPreviewRequest $request, string $targetType, string $target): SymfonyResponse
    {
        $owner = $this->owner($targetType, $target);
        $language = $this->previewLanguage($request);
        $sample = $request->string('sample')->toString() ?: null;

        $rendered = $this->preview->page($request, $owner, $this->builder->editableLayout($owner), (string) $language->code, $sample);

        Inertia::share('storefront', fn (): array => $this->shell->payload($request, $language, [
            'target_type' => $targetType,
            'target_id' => $target,
            'sample' => $sample,
        ]));

        $response = Inertia::render($rendered['component'], $rendered['props'])->toResponse($request);
        $response->headers->add(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store']);

        return $response;
    }

    /**
     * Re-resolves an unsaved layout for the live preview.
     */
    public function resolve(WebsiteBuilderPreviewRequest $request, string $targetType, string $target): JsonResponse
    {
        $owner = $this->owner($targetType, $target);
        $language = $this->previewLanguage($request);

        return response()->json($this->preview->resolve(
            $owner,
            $this->builder->normalize($owner, $request->input('layout')),
            (string) $language->code,
        ));
    }

    private function owner(string $targetType, string $target): Page|StorefrontTemplate
    {
        return match ($targetType) {
            'page' => Page::query()->findOrFail((int) $target),
            'template' => in_array($target, TemplateRegistry::keys(), true) ? StorefrontTemplate::forKey($target) : abort(404),
            default => abort(404),
        };
    }

    private function previewLanguage(Request $request): Language
    {
        $code = $request->string('locale')->toString() ?: Locales::defaultCode();

        $language = Language::query()->where('is_active', true)->where('code', $code)->first()
            ?? Language::query()->where('is_active', true)->where('code', Locales::defaultCode())->first()
            ?? new Language(['code' => $code, 'name' => $code, 'native_name' => $code, 'is_rtl' => false]);

        App::setLocale((string) $language->code);

        return $language;
    }
}
