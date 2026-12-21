<?php

namespace App\Http\Requests\Management;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\Page;
use App\Support\Locales;
use App\Support\RichText;
use App\Support\SlugGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared validation for multilingual CMS content (pages, articles): slug, translations, sanitised rich-text bodies and the publishing workflow.
 */
abstract class ContentUpsertRequest extends FormRequest
{
    /**
     * @return class-string<Page|Article>
     */
    abstract protected function contentModel(): string;

    /**
     * Route parameter holding the content being edited.
     */
    abstract protected function routeParameter(): string;

    /**
     * Additional rules for the concrete content type.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function extraRules(): array
    {
        return [];
    }

    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('cms.create') ?? false;
        }

        return $this->user()?->can('cms.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($this->contentModel(), 'slug')->ignore($this->content()?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date', 'required_if:status,'.ContentStatus::Scheduled->value],

            'translations' => ['nullable', 'array'],
            'translations.*.locale' => ['required_with:translations', 'string', 'max:10', 'distinct'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.summary' => ['nullable', 'string'],
            'translations.*.body' => ['nullable', 'string'],
            ...$this->extraRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'published_at.required_if' => __('Choose when the scheduled content should go live.'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateDefaultTranslation($validator);
            $this->validateStatusChange($validator);
        });
    }

    protected function content(): Page|Article|null
    {
        $content = $this->route($this->routeParameter());

        return $content instanceof Page || $content instanceof Article ? $content : null;
    }

    private function validateDefaultTranslation(Validator $validator): void
    {
        /** @var Collection<int, mixed> $translations */
        $translations = collect($this->arrayInput('translations'));

        if ($translations->isEmpty()) {
            return;
        }

        $defaultIndex = $translations->search(
            fn ($translation): bool => is_array($translation) && ($translation['locale'] ?? null) === Locales::defaultCode(),
        );

        if ($defaultIndex === false) {
            $validator->errors()->add('translations', __('Add an English/default translation.'));

            return;
        }

        $defaultTranslation = $translations->get($defaultIndex);

        if (! is_array($defaultTranslation) || blank($defaultTranslation['title'] ?? null)) {
            $validator->errors()->add("translations.{$defaultIndex}.title", __('Enter the title for the English/default language.'));
        }
    }

    private function validateStatusChange(Validator $validator): void
    {
        $target = ContentStatus::tryFrom($this->string('status')->toString());

        if ($target === null) {
            return;
        }

        $content = $this->content();
        $current = $content?->status;

        if ($content instanceof Page && $content->isSystem() && $target !== ContentStatus::Published) {
            $validator->errors()->add('status', __('The homepage is a system page and always stays published.'));

            return;
        }

        if ($current instanceof ContentStatus && ! $current->canTransitionTo($target)) {
            $validator->errors()->add('status', __('Content cannot move from :from to :to.', [
                'from' => $current->label(),
                'to' => $target->label(),
            ]));

            return;
        }

        if ($target->requiresApproval() && $target !== $current && ! ($this->user()?->can('cms.approve') ?? false)) {
            $validator->errors()->add('status', __('You need CMS approval rights to publish or schedule content. Submit it for review instead.'));
        }

        $publishedAt = $this->input('published_at');

        if (blank($publishedAt) || strtotime((string) $publishedAt) === false) {
            return;
        }

        $publishAt = CarbonImmutable::parse((string) $publishedAt);

        if ($target === ContentStatus::Scheduled && $publishAt->isPast()) {
            $validator->errors()->add('published_at', __('Scheduled content needs a publish time in the future.'));
        }

        if ($target === ContentStatus::Published && $publishAt->isFuture()) {
            $validator->errors()->add('published_at', __('Use the Scheduled status for a future publish time.'));
        }
    }

    protected function prepareForValidation(): void
    {
        /** @var Collection<int, mixed> $translations */
        $translations = collect($this->arrayInput('translations'));
        $defaultLocale = Locales::defaultCode();
        $content = $this->content();

        $title = $this->string('title')->value();
        $summary = $this->input('summary');
        $body = $this->input('body');

        $defaultTranslationIndex = $translations->search(
            fn ($translation): bool => is_array($translation) && ($translation['locale'] ?? null) === $defaultLocale,
        );

        $defaultTranslation = $defaultTranslationIndex === false ? null : $translations->get($defaultTranslationIndex);

        if (is_array($defaultTranslation)) {
            if (filled($defaultTranslation['title'] ?? null)) {
                $title = (string) $defaultTranslation['title'];
            }

            if (array_key_exists('summary', $defaultTranslation)) {
                $summary = blank($defaultTranslation['summary'] ?? null) ? null : (string) $defaultTranslation['summary'];
            }

            if (array_key_exists('body', $defaultTranslation)) {
                $body = blank($defaultTranslation['body'] ?? null) ? null : (string) $defaultTranslation['body'];
            }
        } elseif ($title !== '') {
            $translations->push([
                'locale' => $defaultLocale,
                'title' => $title,
                'summary' => blank($summary) ? null : (string) $summary,
                'body' => blank($body) ? null : (string) $body,
            ]);
        }

        $requestedSlug = trim((string) $this->input('slug', ''));
        $slugBase = $requestedSlug !== '' ? $requestedSlug : ($content?->slug ?: $title);

        $this->merge([
            'slug' => SlugGenerator::unique($slugBase, $this->contentModel(), 'slug', $content?->id),
            'title' => $title,
            'summary' => blank($summary) ? null : $summary,
            'body' => is_string($body) ? RichText::sanitize($body) : null,
            'published_at' => blank($this->input('published_at')) ? null : $this->input('published_at'),
            'translations' => $translations
                ->map(fn ($translation) => is_array($translation) && array_key_exists('body', $translation)
                    ? [...$translation, 'body' => is_string($translation['body']) ? RichText::sanitize($translation['body']) : null]
                    : $translation)
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function arrayInput(string $key): array
    {
        $value = $this->input($key, []);

        return is_array($value) ? $value : [];
    }
}
