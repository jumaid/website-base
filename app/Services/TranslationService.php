<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Support\RichText;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Machine translation for website content via the Google Cloud Translation API (v2), toggled in business settings (OD-01).
 */
class TranslationService
{
    private const string ENDPOINT = 'https://translation.googleapis.com/language/translate/v2';

    /** Email template placeholders such as `{{ order_number }}` are never translated. */
    private const string PLACEHOLDER = '/\{\{\s*[a-z0-9_]+\s*\}\}/i';

    public function isEnabled(): bool
    {
        $settings = BusinessSetting::query()->first();

        return $settings !== null
            && $settings->google_translate_enabled
            && filled($settings->google_translate_api_key);
    }

    /**
     * Translates each non-empty field from the source to the target locale, keeping keys and empty values.
     *
     * @param  array<string, string|null>  $fields
     * @return array<string, string|null>
     *
     * @throws RuntimeException When translation is disabled or the API call fails.
     */
    public function translate(array $fields, string $sourceLocale, string $targetLocale): array
    {
        $settings = BusinessSetting::query()->first();
        $apiKey = $settings?->google_translate_api_key;

        if (! $this->isEnabled() || ! is_string($apiKey)) {
            throw new RuntimeException('Auto-translate is disabled. Enable Google Translate in business settings.');
        }

        $toTranslate = array_filter($fields, fn (?string $value): bool => filled($value));

        if ($toTranslate === []) {
            return $fields;
        }

        $placeholderFields = array_filter($toTranslate, fn (string $value): bool => preg_match(self::PLACEHOLDER, $value) === 1);
        $toTranslate = array_diff_key($toTranslate, $placeholderFields);
        $htmlFields = array_filter($toTranslate, fn (string $value): bool => RichText::looksLikeHtml($value));
        $textFields = array_diff_key($toTranslate, $htmlFields);

        foreach (['text' => $textFields, 'html' => $htmlFields] as $format => $group) {
            if ($group === []) {
                continue;
            }

            foreach ($this->request($apiKey, $group, $sourceLocale, $targetLocale, $format) as $key => $translated) {
                $fields[$key] = $format === 'html' ? RichText::sanitize($translated) : $translated;
            }
        }

        if ($placeholderFields !== []) {
            $protected = array_map(fn (string $value): string => $this->protectPlaceholders($value), $placeholderFields);

            foreach ($this->request($apiKey, $protected, $sourceLocale, $targetLocale, 'html') as $key => $translated) {
                $fields[$key] = $this->restorePlaceholders($translated, RichText::looksLikeHtml($placeholderFields[$key]));
            }
        }

        return $fields;
    }

    /**
     * Marks `{{ placeholder }}` tokens (email templates) as not-to-translate; plain text is escaped so it can be
     * sent in HTML mode.
     */
    private function protectPlaceholders(string $value): string
    {
        $html = RichText::looksLikeHtml($value) ? $value : e($value);

        return (string) preg_replace(self::PLACEHOLDER, '<span translate="no">$0</span>', $html);
    }

    private function restorePlaceholders(string $translated, bool $isHtml): ?string
    {
        $restored = (string) preg_replace('/<span translate="no">\s*(\{\{\s*[a-z0-9_]+\s*\}\})\s*<\/span>/i', '$1', $translated);

        return $isHtml ? RichText::sanitize($restored) : html_entity_decode($restored, ENT_QUOTES | ENT_HTML5);
    }

    /**
     * @param  array<string, string>  $group
     * @return array<string, string>
     */
    private function request(string $apiKey, array $group, string $sourceLocale, string $targetLocale, string $format): array
    {
        $response = Http::asJson()
            ->timeout(20)
            ->post(self::ENDPOINT.'?key='.urlencode($apiKey), [
                'q' => array_values($group),
                'source' => $sourceLocale,
                'target' => $targetLocale,
                'format' => $format,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Google Translate request failed: '.($response->json('error.message') ?? $response->status()));
        }

        /** @var array<int, array{translatedText?: string}> $translations */
        $translations = $response->json('data.translations', []);
        $translated = [];

        foreach (array_keys($group) as $index => $key) {
            $value = (string) ($translations[$index]['translatedText'] ?? '');
            $translated[$key] = $format === 'html' ? $value : html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
        }

        return $translated;
    }
}
