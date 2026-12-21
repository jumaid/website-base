<?php

namespace App\Support;

use App\Models\Language;

/**
 * Shared lookups for the active website languages (OD-01).
 */
class Locales
{
    /**
     * The default active locale code, falling back to the first active language and finally `en`.
     */
    public static function defaultCode(): string
    {
        return once(fn (): string => (string) (Language::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->value('code')
            ?? Language::query()->where('is_active', true)->orderBy('name')->value('code')
            ?? 'en'));
    }

    /**
     * Active languages for admin translation tabs, default first.
     *
     * @return array<int, array{code: string, name: string, native_name: string, is_rtl: bool, is_default: bool}>
     */
    public static function activeOptions(): array
    {
        return Language::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['code', 'name', 'native_name', 'is_rtl', 'is_default'])
            ->map(fn (Language $language): array => [
                'code' => (string) $language->code,
                'name' => (string) $language->name,
                'native_name' => (string) $language->native_name,
                'is_rtl' => (bool) $language->is_rtl,
                'is_default' => (bool) $language->is_default,
            ])
            ->values()
            ->all();
    }
}
