<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\EmailTemplateUpdateRequest;
use App\Mail\TemplatedEmail;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateTranslation;
use App\Services\EmailTemplateService;
use App\Support\CmsContentPayload;
use App\Support\EmailTemplateRegistry;
use App\Support\Locales;
use App\Support\TranslationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editable, multilingual transactional email templates (§3.6). The set of emails is fixed in code
 * (`EmailTemplateRegistry`), so templates are edited or reset to their default, never created or deleted.
 */
class EmailTemplateController extends Controller
{
    public function __construct(private readonly EmailTemplateService $templates) {}

    public function index(Request $request): Response
    {
        $this->templates->ensureAll();

        $search = $request->string('search')->trim()->toString();
        $audience = $request->string('audience')->toString();
        $activeLocales = collect(Locales::activeOptions())->pluck('code');

        $rows = EmailTemplate::query()
            ->with('translations:id,email_template_id,locale,subject')
            ->get()
            ->map(function (EmailTemplate $template) use ($activeLocales): ?array {
                $definition = EmailTemplateRegistry::find($template->key);

                if ($definition === null) {
                    return null;
                }

                return [
                    'key' => $template->key,
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'audience' => $definition['audience'],
                    'is_enabled' => $template->is_enabled || in_array($template->key, EmailTemplateRegistry::ALWAYS_ENABLED, true),
                    'subject' => TranslationSync::pick($template->translations, Locales::defaultCode(), 'subject'),
                    'translated_locales' => $template->translations->pluck('locale')->intersect($activeLocales)->values()->all(),
                    'updated_at' => $template->updated_at?->toIso8601String(),
                ];
            })
            ->filter()
            ->filter(fn (array $row): bool => $audience === '' || $row['audience'] === $audience)
            ->filter(fn (array $row): bool => $search === '' || str_contains(mb_strtolower($row['name'].' '.$row['subject'].' '.$row['description']), mb_strtolower($search)))
            ->sortBy(fn (array $row): int => (int) array_search($row['key'], array_keys(EmailTemplateRegistry::all()), true))
            ->values();

        return Inertia::render('management/EmailTemplates/Index', [
            'templates' => $rows,
            'filters' => ['search' => $search, 'audience' => $audience],
            'languages' => Locales::activeOptions(),
            'can_manage' => $request->user()?->can('cms.manage') ?? false,
        ]);
    }

    public function show(Request $request, string $templateKey): Response
    {
        $template = $this->resolve($templateKey);
        $definition = $this->templates->definition($templateKey);
        $samples = $this->templates->sampleVariables($templateKey);

        $previews = collect(Locales::activeOptions())
            ->mapWithKeys(fn (array $language): array => [
                $language['code'] => $this->templates->render($templateKey, $language['code'], $samples, ignoreDisabled: true),
            ])
            ->all();

        return Inertia::render('management/EmailTemplates/Show', [
            'template' => $this->payload($template, $definition),
            'previews' => $previews,
            'can_manage' => $request->user()?->can('cms.manage') ?? false,
            ...CmsContentPayload::formProps(),
        ]);
    }

    public function update(EmailTemplateUpdateRequest $request, string $templateKey): RedirectResponse
    {
        $template = $this->resolve($templateKey);
        $translations = $request->translationRows();
        $isEnabled = $request->boolean('is_enabled');

        DB::transaction(function () use ($template, $isEnabled, $translations): void {
            $template->update([
                'is_enabled' => in_array($template->key, EmailTemplateRegistry::ALWAYS_ENABLED, true) || $isEnabled,
            ]);

            TranslationSync::sync($template->translations(), $translations, EmailTemplate::TRANSLATABLE_FIELDS);
            $template->touch();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Email template saved.')]);

        return back(fallback: route('email-templates.show', ['templateKey' => $templateKey]));
    }

    public function reset(string $templateKey): RedirectResponse
    {
        $this->templates->resetToDefault($this->resolve($templateKey));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Email template reset to the default text.')]);

        return back(fallback: route('email-templates.show', ['templateKey' => $templateKey]));
    }

    /**
     * Sends the template with sample data to the signed-in staff member, in the chosen language.
     */
    public function sendTest(Request $request, string $templateKey): RedirectResponse
    {
        $this->resolve($templateKey);
        $locale = $request->string('locale')->toString() ?: Locales::defaultCode();
        $email = (string) $request->user()?->email;

        $rendered = $this->templates->render($templateKey, $locale, $this->templates->sampleVariables($templateKey), ignoreDisabled: true);

        if ($rendered !== null && $email !== '') {
            Mail::to($email)->sendNow(new TemplatedEmail($templateKey, '[Test] '.$rendered['subject'], $rendered['html'], $rendered['locale']));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test email sent to :email.', ['email' => $email])]);

        return back(fallback: route('email-templates.show', ['templateKey' => $templateKey]));
    }

    private function resolve(string $templateKey): EmailTemplate
    {
        abort_unless(EmailTemplateRegistry::find($templateKey) !== null, 404);

        return $this->templates->template($templateKey);
    }

    /**
     * @param  array{name: string, description: string, audience: string, placeholders: array<string, string>, subject: string, body: string}  $definition
     * @return array<string, mixed>
     */
    private function payload(EmailTemplate $template, array $definition): array
    {
        return [
            'key' => $template->key,
            'name' => $definition['name'],
            'description' => $definition['description'],
            'audience' => $definition['audience'],
            'is_enabled' => $template->is_enabled,
            'always_enabled' => in_array($template->key, EmailTemplateRegistry::ALWAYS_ENABLED, true),
            'placeholders' => collect($definition['placeholders'])
                ->map(fn (string $description, string $name): array => [
                    'name' => $name,
                    'description' => $description,
                    'is_block' => in_array($name, EmailTemplateRegistry::BLOCK_PLACEHOLDERS, true),
                ])
                ->values()
                ->all(),
            'translations' => $template->translations
                ->map(fn (EmailTemplateTranslation $translation): array => $translation->only(['locale', 'subject', 'body']))
                ->values()
                ->all(),
            'updated_at' => $template->updated_at?->toIso8601String(),
        ];
    }
}
