<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\StorefrontSettingUpdateRequest;
use App\Models\StorefrontSetting;
use App\Support\CmsContentPayload;
use App\Support\TranslationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Site-wide storefront settings (the builder's global sections): announcement bar, header logo, footer text and contact/social links.
 * Page content (hero, featured items, blocks) is edited in the website builder.
 */
class StorefrontSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('management/Storefront/Settings/Edit', [
            'settings' => CmsContentPayload::storefrontSettings(),
            'can_manage' => $request->user()?->can('cms.manage') ?? false,
            ...CmsContentPayload::formProps(),
        ]);
    }

    public function update(StorefrontSettingUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $settings = StorefrontSetting::query()->firstOrNew();
            $settings->fill(collect($validated)->except('translations')->all())->save();

            TranslationSync::sync(
                $settings->translations(),
                $validated['translations'] ?? [],
                StorefrontSetting::TRANSLATABLE_FIELDS,
                requireFirstField: false,
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storefront settings updated.')]);

        return back(fallback: route('storefront.settings.edit'));
    }
}
