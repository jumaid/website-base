<?php

namespace App\Http\Requests\Management;

use App\Enums\NavigationLinkType;
use App\Models\ContentCategory;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\Locales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class NavigationItemUpsertRequest extends FormRequest
{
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
            'menu' => ['required', Rule::in(NavigationItem::MENUS)],
            'label' => ['required', 'string', 'max:255'],
            'link_type' => ['required', Rule::enum(NavigationLinkType::class)],
            'url' => ['nullable', 'string', 'max:2048', 'required_if:link_type,'.NavigationLinkType::Url->value],
            'linkable_id' => ['nullable', 'integer'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'open_in_new_tab' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'translations' => ['nullable', 'array'],
            'translations.*.locale' => ['required_with:translations', 'string', 'max:10', 'distinct'],
            'translations.*.label' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $linkType = NavigationLinkType::tryFrom($this->string('link_type')->toString());

            if ($linkType === null || ! $linkType->requiresLinkable()) {
                return;
            }

            $linkableId = $this->integer('linkable_id');
            $exists = $linkableId > 0 && match ($linkType) {
                NavigationLinkType::Page => Page::query()->whereKey($linkableId)->exists(),
                NavigationLinkType::ContentCategory => ContentCategory::query()->whereKey($linkableId)->exists(),
                default => false,
            };

            if (! $exists) {
                $validator->errors()->add('linkable_id', __('Choose what this menu item links to.'));
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $translationsInput = $this->input('translations', []);
        $translations = collect(is_array($translationsInput) ? $translationsInput : []);
        $defaultLocale = Locales::defaultCode();
        $defaultTranslation = $translations->first(
            fn ($translation): bool => is_array($translation) && ($translation['locale'] ?? null) === $defaultLocale,
        );

        $label = is_array($defaultTranslation) && filled($defaultTranslation['label'] ?? null)
            ? (string) $defaultTranslation['label']
            : $this->string('label')->trim()->value();

        if (! is_array($defaultTranslation) && $label !== '') {
            $translations->push(['locale' => $defaultLocale, 'label' => $label]);
        }

        $linkType = NavigationLinkType::tryFrom($this->string('link_type')->toString());

        $this->merge([
            'label' => $label,
            'url' => $linkType === NavigationLinkType::Url ? $this->input('url') : null,
            'linkable_id' => $linkType?->requiresLinkable() ? $this->input('linkable_id') : null,
            'translations' => $translations->values()->all(),
        ]);
    }
}
