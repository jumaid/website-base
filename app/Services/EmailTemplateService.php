<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\EmailTemplate;
use App\Models\Language;
use App\Models\StorefrontSetting;
use App\Support\EmailBlocks;
use App\Support\EmailTemplateRegistry;
use App\Support\Locales;
use App\Support\RichText;
use App\Support\TranslationSync;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stores and renders the editable transactional email templates (§3.6).
 *
 * Templates are rendered in the recipient's locale, falling back to the default language and then to the built-in
 * English defaults, so an email is never sent blank. The rendered body is wrapped in the shared mail layout
 * (`resources/views/mail/templated.blade.php`), which is RTL-aware.
 */
class EmailTemplateService
{
    /**
     * Creates any template row that does not exist yet, seeded with its default English copy.
     */
    public function ensureAll(): void
    {
        $existing = EmailTemplate::query()->pluck('key')->all();

        foreach (array_diff(array_keys(EmailTemplateRegistry::all()), $existing) as $key) {
            $this->createFromDefaults($key);
        }
    }

    public function template(string $key): EmailTemplate
    {
        $this->assertKnown($key);

        return EmailTemplate::query()->with('translations')->where('key', $key)->first()
            ?? $this->createFromDefaults($key);
    }

    /**
     * Replaces the template's copy with the built-in default (default language only; other translations removed).
     */
    public function resetToDefault(EmailTemplate $template): void
    {
        $definition = $this->definition($template->key);

        DB::transaction(function () use ($template, $definition): void {
            $template->translations()->delete();
            $template->translations()->create([
                'locale' => Locales::defaultCode(),
                'subject' => $definition['subject'],
                'body' => $definition['body'],
            ]);
            $template->update(['is_enabled' => true]);
        });
    }

    /**
     * Renders a template for a locale; returns null when the template is switched off.
     *
     * @param  array<string, string|null>  $variables  Values for the template's placeholders.
     * @return array{subject: string, html: string, locale: string}|null
     */
    public function render(string $key, ?string $locale, array $variables, bool $ignoreDisabled = false): ?array
    {
        $template = $this->template($key);

        if (! $template->is_enabled && ! $ignoreDisabled && ! in_array($key, EmailTemplateRegistry::ALWAYS_ENABLED, true)) {
            return null;
        }

        $locale = $this->resolveLocale($locale);
        $definition = $this->definition($key);
        $variables += ['business_name' => $this->businessName()];

        $subject = TranslationSync::pick($template->translations, $locale, 'subject', $definition['subject']) ?? $definition['subject'];
        $body = TranslationSync::pick($template->translations, $locale, 'body', $definition['body']) ?? $definition['body'];

        return [
            'subject' => $this->replaceText($subject, $variables),
            'html' => view('mail.templated', [
                'body' => $this->replaceHtml(RichText::sanitize($body) ?? '', $variables),
                'locale' => $locale,
                'isRtl' => $this->isRtl($locale),
                'businessName' => $this->businessName(),
                'logoUrl' => $this->logoUrl(),
                'contactEmail' => StorefrontSetting::current()->contact_email,
                'contactPhone' => StorefrontSetting::current()->contact_phone,
            ])->render(),
            'locale' => $locale,
        ];
    }

    /**
     * Example values for previews and test sends.
     *
     * @return array<string, string>
     */
    public function sampleVariables(string $key): array
    {
        $samples = [
            'customer_name' => 'Aisha Ali',
            'customer_email' => 'aisha@example.com',
            'user_name' => 'Aisha Ali',
            'title' => __('Background job failed'),
            'message' => __('An email could not be sent after several attempts.'),
            'action_url' => url('/'),
            'reset_url' => url('/'),
            'reset_button' => EmailBlocks::button(url('/'), __('Reset password')),
            'expires_in_minutes' => '60',
            'subject' => 'Special offer: 15% off',
            'message_block' => EmailBlocks::paragraphs("Our special offer is here.\n\nOrder before Friday to get 15% off."),
            'action_button' => EmailBlocks::button(url('/'), __('See the offer')),
            'unsubscribe_url' => url('/'),
        ];

        return array_intersect_key($samples, $this->definition($key)['placeholders']);
    }

    /**
     * @return array{name: string, description: string, audience: 'customer'|'staff'|'account', placeholders: array<string, string>, subject: string, body: string}
     */
    public function definition(string $key): array
    {
        return EmailTemplateRegistry::find($key) ?? throw new InvalidArgumentException("Unknown email template [{$key}].");
    }

    private function createFromDefaults(string $key): EmailTemplate
    {
        $definition = $this->definition($key);

        return DB::transaction(function () use ($key, $definition): EmailTemplate {
            $template = EmailTemplate::query()->firstOrCreate(['key' => $key], ['is_enabled' => true]);

            if (! $template->translations()->exists()) {
                $template->translations()->create([
                    'locale' => Locales::defaultCode(),
                    'subject' => $definition['subject'],
                    'body' => $definition['body'],
                ]);
            }

            return $template->load('translations');
        });
    }

    private function assertKnown(string $key): void
    {
        $this->definition($key);
    }

    /**
     * @param  array<string, string|null>  $variables
     */
    private function replaceText(string $text, array $variables): string
    {
        return (string) preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function (array $match) use ($variables): string {
            $name = strtolower($match[1]);

            if (in_array($name, EmailTemplateRegistry::BLOCK_PLACEHOLDERS, true)) {
                return '';
            }

            return (string) ($variables[$name] ?? '');
        }, $text);
    }

    /**
     * Replaces placeholders in sanitised HTML: text values are escaped; block placeholders standing alone in a
     * paragraph replace the whole paragraph so tables and buttons are not nested inside `<p>`.
     *
     * @param  array<string, string|null>  $variables
     */
    private function replaceHtml(string $html, array $variables): string
    {
        $blockPattern = implode('|', EmailTemplateRegistry::BLOCK_PLACEHOLDERS);

        $html = (string) preg_replace_callback(
            '/<p>\s*\{\{\s*('.$blockPattern.')\s*\}\}\s*<\/p>/i',
            fn (array $match): string => (string) ($variables[strtolower($match[1])] ?? ''),
            $html,
        );

        // Links whose href is a placeholder (the sanitiser may URL-encode the braces).
        $html = (string) preg_replace_callback(
            '/href="(?:\{\{|%7B%7B)(?:\s|%20)*([a-z0-9_]+)(?:\s|%20)*(?:\}\}|%7D%7D)"/i',
            fn (array $match): string => 'href="'.e((string) ($variables[strtolower($match[1])] ?? '#')).'"',
            $html,
        );

        return (string) preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function (array $match) use ($variables): string {
            $name = strtolower($match[1]);
            $value = (string) ($variables[$name] ?? '');

            return in_array($name, EmailTemplateRegistry::BLOCK_PLACEHOLDERS, true) ? $value : e($value);
        }, $html);
    }

    private function resolveLocale(?string $locale): string
    {
        if ($locale !== null && Language::query()->where('code', $locale)->where('is_active', true)->exists()) {
            return $locale;
        }

        return Locales::defaultCode();
    }

    private function isRtl(string $locale): bool
    {
        return (bool) Language::query()->where('code', $locale)->value('is_rtl');
    }

    private function businessName(): string
    {
        return (string) (BusinessSetting::query()->value('name') ?: config('app.name'));
    }

    private function logoUrl(): ?string
    {
        $logo = StorefrontSetting::current()->logo_url;

        if (! is_string($logo) || $logo === '') {
            return null;
        }

        return str_starts_with($logo, 'http') ? $logo : url($logo);
    }
}
