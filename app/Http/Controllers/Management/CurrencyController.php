<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\CurrencyUpsertRequest;
use App\Http\Requests\Management\ExchangeRateUpsertRequest;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Support\DateValueFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CurrencyController extends Controller
{
    public function index(Request $request): Response
    {
        $currencySearch = $request->string('currency_search')->toString();
        $currencyStatus = $request->string('currency_status')->toString();
        $exchangeSearch = $request->string('exchange_search')->toString();

        $currencies = Currency::query()
            ->when($currencySearch !== '', fn ($query) => $query
                ->where('code', 'like', "%{$currencySearch}%")
                ->orWhere('name', 'like', "%{$currencySearch}%"))
            ->when($currencyStatus === 'active', fn ($query) => $query->where('is_active', true))
            ->when($currencyStatus === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get([
                'id',
                'code',
                'name',
                'symbol',
                'decimal_places',
                'is_base',
                'is_active',
                'created_at',
                'updated_at',
            ]);

        $exchangeRates = ExchangeRate::query()
            ->when($exchangeSearch !== '', fn ($query) => $query
                ->where('from_currency', 'like', "%{$exchangeSearch}%")
                ->orWhere('to_currency', 'like', "%{$exchangeSearch}%")
                ->orWhere('source', 'like', "%{$exchangeSearch}%"))
            ->orderByDesc('rate_date')
            ->orderBy('from_currency')
            ->orderBy('to_currency')
            ->get([
                'id',
                'from_currency',
                'to_currency',
                'rate',
                'rate_date',
                'source',
                'created_at',
                'updated_at',
            ]);

        return Inertia::render('management/Currencies/Index', [
            'currencies' => $currencies,
            'exchangeRates' => $exchangeRates,
            'filters' => [
                'currency_search' => $currencySearch,
                'currency_status' => $currencyStatus,
                'exchange_search' => $exchangeSearch,
            ],
        ]);
    }

    public function store(CurrencyUpsertRequest $request): RedirectResponse
    {
        $currency = Currency::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency created.')]);

        return to_route('currencies.show', $currency);
    }

    public function update(CurrencyUpsertRequest $request, Currency $currency): RedirectResponse
    {
        $currency->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency updated.')]);

        return redirect()->back(302, [], route('currencies.index'));
    }

    public function show(Currency $currency): Response
    {
        return Inertia::render('management/Currencies/Show', [
            'currency' => [
                'id' => $currency->id,
                'code' => $currency->code,
                'name' => $currency->name,
                'symbol' => $currency->symbol,
                'decimal_places' => $currency->decimal_places,
                'is_base' => $currency->is_base,
                'is_active' => $currency->is_active,
                'created_at' => $currency->created_at?->toIso8601String(),
                'updated_at' => $currency->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Currency $currency): RedirectResponse
    {
        $currency->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency deleted.')]);

        return to_route('currencies.index');
    }

    public function storeExchangeRate(ExchangeRateUpsertRequest $request): RedirectResponse
    {
        $exchangeRate = ExchangeRate::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exchange rate created.')]);

        return to_route('exchange-rates.show', $exchangeRate);
    }

    public function updateExchangeRate(ExchangeRateUpsertRequest $request, ExchangeRate $exchangeRate): RedirectResponse
    {
        $exchangeRate->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exchange rate updated.')]);

        return redirect()->back(302, [], route('currencies.index'));
    }

    public function showExchangeRate(ExchangeRate $exchangeRate): Response
    {
        return Inertia::render('management/Currencies/ExchangeRateShow', [
            'exchangeRate' => [
                'id' => $exchangeRate->id,
                'from_currency' => $exchangeRate->from_currency,
                'to_currency' => $exchangeRate->to_currency,
                'rate' => $exchangeRate->rate,
                'rate_date' => DateValueFormatter::toDateString($exchangeRate->rate_date),
                'source' => $exchangeRate->source,
                'created_at' => $exchangeRate->created_at?->toIso8601String(),
                'updated_at' => $exchangeRate->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroyExchangeRate(ExchangeRate $exchangeRate): RedirectResponse
    {
        $exchangeRate->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exchange rate deleted.')]);

        return to_route('currencies.index');
    }
}
