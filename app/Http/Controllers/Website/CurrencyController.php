<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\StorefrontCurrencyRequest;
use App\Support\StorefrontCurrency;
use Illuminate\Http\RedirectResponse;

/**
 * Visitor currency switch (OD-08): MVR for local, USD or another active currency for international visitors.
 */
class CurrencyController extends Controller
{
    public function __invoke(StorefrontCurrencyRequest $request): RedirectResponse
    {
        StorefrontCurrency::set((string) $request->validated('currency'));

        return back();
    }
}
