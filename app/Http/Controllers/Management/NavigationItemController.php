<?php

namespace App\Http\Controllers\Management;

use App\Enums\NavigationLinkType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Management\NavigationItemUpsertRequest;
use App\Models\ContentCategory;
use App\Models\NavigationItem;
use App\Models\NavigationItemTranslation;
use App\Models\Page;
use App\Support\CmsContentPayload;
use App\Support\TranslationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Storefront header and footer menus.
 */
class NavigationItemController extends Controller
{
    public function index(Request $request): Response
    {
        $items = NavigationItem::query()
            ->with('translations')
            ->orderBy('menu')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (NavigationItem $item): array => [
                'id' => $item->id,
                'menu' => $item->menu,
                'label' => $item->label,
                'link_type' => $item->link_type->value,
                'link_type_label' => $item->link_type->label(),
                'url' => $item->url,
                'linkable_id' => $item->linkable_id,
                'linkable_label' => $item->linkableLabel(),
                'sort_order' => $item->sort_order,
                'open_in_new_tab' => $item->open_in_new_tab,
                'is_active' => $item->is_active,
                'translations' => $item->translations->map(fn (NavigationItemTranslation $translation): array => [
                    'locale' => $translation->locale,
                    'label' => $translation->label,
                ])->values()->all(),
            ])
            ->groupBy('menu');

        return Inertia::render('management/Storefront/Navigation/Index', [
            'menus' => collect(NavigationItem::MENUS)
                ->mapWithKeys(fn (string $menu): array => [$menu => $items->get($menu, collect())->values()])
                ->all(),
            'link_type_options' => NavigationLinkType::options(),
            'linkable_options' => [
                NavigationLinkType::Page->value => Page::query()->orderBy('title')->get(['id', 'title'])
                    ->map(fn (Page $page): array => ['value' => $page->id, 'label' => $page->title])->values(),
                NavigationLinkType::ContentCategory->value => ContentCategory::query()->orderBy('name')->get(['id', 'name'])
                    ->map(fn (ContentCategory $category): array => ['value' => $category->id, 'label' => $category->name])->values(),
            ],
            'permissions' => CmsContentPayload::permissions($request->user()),
            ...CmsContentPayload::formProps(),
        ]);
    }

    public function store(NavigationItemUpsertRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $item = NavigationItem::query()->create(collect($validated)->except('translations')->all());
            TranslationSync::sync($item->translations(), $validated['translations'] ?? [], ['label']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menu item created.')]);

        return to_route('storefront.navigation.index');
    }

    public function update(NavigationItemUpsertRequest $request, NavigationItem $navigationItem): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($navigationItem, $validated): void {
            $navigationItem->update(collect($validated)->except('translations')->all());
            TranslationSync::sync($navigationItem->translations(), $validated['translations'] ?? [], ['label']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menu item updated.')]);

        return to_route('storefront.navigation.index');
    }

    public function destroy(NavigationItem $navigationItem): RedirectResponse
    {
        $navigationItem->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menu item deleted.')]);

        return to_route('storefront.navigation.index');
    }
}
