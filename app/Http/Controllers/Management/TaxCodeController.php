<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\TaxCodeUpsertRequest;
use App\Models\TaxCode;
use App\Support\DateValueFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaxCodeController extends Controller
{
    /**
     * Display tax code settings.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $sector = $request->string('sector')->toString();
        $status = $request->string('status')->toString();

        $taxCodes = TaxCode::query()
            ->when($search !== '', fn ($query) => $query
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%"))
            ->when($sector !== '' && $sector !== 'all', fn ($query) => $query->where('sector', $sector))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('code')
            ->orderByDesc('effective_from')
            ->get([
                'id',
                'code',
                'name',
                'sector',
                'rate',
                'effective_from',
                'effective_to',
                'is_inclusive',
                'is_active',
                'reference',
                'created_at',
                'updated_at',
            ]);

        return Inertia::render('management/Taxes/Index', [
            'taxCodes' => $taxCodes,
            'filters' => [
                'search' => $search,
                'sector' => $sector,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Store a newly created tax code row.
     */
    public function store(TaxCodeUpsertRequest $request): RedirectResponse
    {
        $taxCode = TaxCode::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax code created.')]);

        return to_route('taxes.show', $taxCode);
    }

    /**
     * Update an existing tax code row.
     */
    public function update(TaxCodeUpsertRequest $request, TaxCode $taxCode): RedirectResponse
    {
        $taxCode->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax code updated.')]);

        return redirect()->back(302, [], route('taxes.index'));
    }

    public function show(TaxCode $taxCode): Response
    {
        return Inertia::render('management/Taxes/Show', [
            'taxCode' => [
                'id' => $taxCode->id,
                'code' => $taxCode->code,
                'name' => $taxCode->name,
                'sector' => $taxCode->sector,
                'rate' => $taxCode->rate,
                'effective_from' => DateValueFormatter::toDateString($taxCode->effective_from),
                'effective_to' => DateValueFormatter::toDateString($taxCode->effective_to),
                'is_inclusive' => $taxCode->is_inclusive,
                'is_active' => $taxCode->is_active,
                'reference' => $taxCode->reference,
                'created_at' => $taxCode->created_at?->toIso8601String(),
                'updated_at' => $taxCode->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroy(TaxCode $taxCode): RedirectResponse
    {
        $taxCode->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax code deleted.')]);

        return to_route('taxes.index');
    }
}
