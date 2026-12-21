import type { CmsLanguage } from '@/types';

type TranslationSource = { locale: string } & Record<string, unknown>;

/**
 * Builds one editable translation row per language for a multilingual form.
 * Missing default-locale values fall back to the record's base fields.
 */
export const buildTranslationRows = <TField extends string>(
    languages: CmsLanguage[],
    defaultLocale: string,
    fields: readonly TField[],
    existing: TranslationSource[] = [],
    baseValues: Partial<Record<TField, string | null>> = {},
): Array<{ locale: string } & Record<TField, string>> =>
    languages.map((language) => {
        const translation = existing.find(
            (entry) => entry.locale === language.code,
        );
        const values: Record<string, string> = {};

        fields.forEach((field) => {
            const translated = translation?.[field];
            const fallback =
                language.code === defaultLocale ? baseValues[field] : null;

            values[field] =
                typeof translated === 'string' ? translated : (fallback ?? '');
        });

        return { locale: language.code, ...values } as {
            locale: string;
        } & Record<TField, string>;
    });

/** Value of a field in the default-locale row, trimmed. */
export const defaultTranslationValue = (
    rows: Array<{ locale: string } & Record<string, string>>,
    defaultLocale: string,
    field: string,
): string =>
    (
        rows.find((row) => row.locale === defaultLocale)?.[field] ??
        rows[0]?.[field] ??
        ''
    ).trim();

/** Languages to render, falling back to English when none are configured. */
export const languagesOrDefault = (languages: CmsLanguage[]): CmsLanguage[] =>
    languages.length > 0
        ? languages
        : [
              {
                  code: 'en',
                  name: 'English',
                  native_name: 'English',
                  is_rtl: false,
                  is_default: true,
              },
          ];
