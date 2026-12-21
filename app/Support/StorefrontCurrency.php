<?php

namespace App\Support;

use App\Models\BusinessSetting;
use App\Models\Currency;

/**
 * Storefront display currency (OD-08): MVR (base) for local visitors, USD or another active currency when chosen.
 */
class StorefrontCurrency
{
    public const string SESSION_KEY = 'storefront_currency';

    public static function base(): string
    {
        return once(fn (): string => (string) (Currency::query()->where('is_base', true)->value('code')
            ?? BusinessSetting::query()->value('default_currency_code')
            ?? 'MVR'));
    }

    /**
     * Active currencies visitors can switch between, base first.
     *
     * @return array<int, array{code: string, symbol: string, decimal_places: int}>
     */
    public static function options(): array
    {
        return once(function (): array {
            $options = Currency::query()
                ->where('is_active', true)
                ->orderByDesc('is_base')
                ->orderBy('code')
                ->get(['code', 'symbol', 'decimal_places'])
                ->map(fn (Currency $currency): array => [
                    'code' => (string) $currency->code,
                    'symbol' => (string) ($currency->symbol ?: $currency->code),
                    'decimal_places' => (int) ($currency->decimal_places ?? 2),
                ])
                ->values()
                ->all();

            return $options !== [] ? $options : [['code' => self::base(), 'symbol' => self::base(), 'decimal_places' => 2]];
        });
    }

    public static function current(): string
    {
        $selected = session(self::SESSION_KEY);

        return is_string($selected) && self::isSupported($selected) ? $selected : self::base();
    }

    public static function isSupported(string $code): bool
    {
        return collect(self::options())->contains('code', $code);
    }

    public static function set(string $code): void
    {
        if (self::isSupported($code)) {
            session([self::SESSION_KEY => $code]);
        }
    }
}
