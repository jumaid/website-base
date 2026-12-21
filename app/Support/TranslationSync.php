<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Upserts a model's per-locale translation rows from validated form input and removes locales that were dropped.
 */
class TranslationSync
{
    /**
     * @param  HasMany<covariant Model, covariant Model>  $relation
     * @param  array<int, array<string, mixed>>  $translations
     * @param  list<string>  $fields  Translatable columns.
     * @param  bool  $requireFirstField  Keep a locale only when the first field is filled; otherwise when any field is.
     */
    public static function sync(HasMany $relation, array $translations, array $fields, bool $requireFirstField = true): void
    {
        $requiredFields = $requireFirstField ? [$fields[0]] : $fields;

        $byLocale = collect($translations)
            ->filter(fn (array $translation): bool => filled($translation['locale'] ?? null)
                && collect($requiredFields)->contains(fn (string $field): bool => filled($translation[$field] ?? null)))
            ->mapWithKeys(fn (array $translation): array => [
                (string) $translation['locale'] => collect($fields)
                    ->mapWithKeys(fn (string $field): array => [
                        $field => blank($translation[$field] ?? null) ? null : (string) $translation[$field],
                    ])
                    ->all(),
            ]);

        foreach ($byLocale as $locale => $payload) {
            $relation->updateOrCreate(['locale' => $locale], $payload);
        }

        $relation->getQuery()
            ->clone()
            ->when($byLocale->isNotEmpty(), fn ($query) => $query->whereNotIn('locale', $byLocale->keys()->all()))
            ->delete();
    }

    /**
     * Picks a translated value for the locale, falling back to the default locale and then the base value.
     *
     * @param  iterable<int, Model>  $translations
     */
    public static function pick(iterable $translations, string $locale, string $field, ?string $fallback = null): ?string
    {
        $defaultLocale = Locales::defaultCode();
        $candidates = collect($translations);

        foreach ([$locale, $defaultLocale] as $candidateLocale) {
            $value = $candidates->firstWhere('locale', $candidateLocale)?->getAttribute($field);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return $fallback;
    }
}
