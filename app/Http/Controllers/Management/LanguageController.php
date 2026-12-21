<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\LanguageUpsertRequest;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LanguageController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $languages = Language::query()
            ->when($search !== '', fn ($query) => $query
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('native_name', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->get([
                'id',
                'code',
                'name',
                'native_name',
                'is_rtl',
                'is_active',
                'is_default',
            ]);

        return Inertia::render('management/Languages/Index', [
            'languages' => $languages,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(LanguageUpsertRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        if (($payload['is_default'] ?? false) === true) {
            Language::query()->update(['is_default' => false]);
        }

        Language::query()->create($payload);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Language created.')]);

        return to_route('languages.index');
    }

    public function update(LanguageUpsertRequest $request, Language $language): RedirectResponse
    {
        $payload = $request->validated();

        if (($payload['is_default'] ?? false) === true) {
            Language::query()->whereKeyNot($language->id)->update(['is_default' => false]);
        }

        $language->update($payload);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Language updated.')]);

        return to_route('languages.index');
    }

    public function destroy(Language $language): RedirectResponse
    {
        if ($language->is_default) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Default language cannot be deleted.')]);

            return back();
        }

        $language->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Language deleted.')]);

        return to_route('languages.index');
    }
}
