<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import TranslationTabs from '@/components/forms/TranslationTabs.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import websiteDataRoutes from '@/routes/website-data';

type LanguageOption = {
    code: string;
    name: string;
    native_name: string;
    is_rtl: boolean;
    is_default: boolean;
};

type WebsiteDataTranslation = {
    locale: string;
    page_title: string | null;
    meta_title: string | null;
    meta_description: string | null;
    og_title: string | null;
    og_description: string | null;
    excerpt: string | null;
};

type WebsiteDataState = {
    canonical_url: string | null;
    social_image_url: string | null;
    robots_noindex: boolean;
    robots_nofollow: boolean;
    is_published: boolean;
    published_at: string | null;
    translations: WebsiteDataTranslation[];
};

const props = defineProps<{
    open: boolean;
    entityType: 'page' | 'article';
    entityId: number | null;
    entityTitle: string;
    entityLabel: string;
    websiteData: WebsiteDataState | null;
    languages: LanguageOption[];
    defaultLocale: string;
    backUrl: string;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const activeLocale = ref('');
const showDiscardConfirmation = ref(false);

type FormTranslationState = {
    locale: string;
    page_title: string;
    meta_title: string;
    meta_description: string;
    og_title: string;
    og_description: string;
    excerpt: string;
};

type FormState = {
    canonical_url: string;
    social_image_url: string;
    robots_noindex: boolean;
    robots_nofollow: boolean;
    is_published: boolean;
    published_at: string;
    back_url: string;
    translations: FormTranslationState[];
};

const buildFormState = (): FormState => {
    const translationLookup = new Map(
        (props.websiteData?.translations ?? []).map((translation) => [
            translation.locale,
            translation,
        ]),
    );

    return {
        canonical_url: props.websiteData?.canonical_url ?? '',
        social_image_url: props.websiteData?.social_image_url ?? '',
        robots_noindex: props.websiteData?.robots_noindex ?? false,
        robots_nofollow: props.websiteData?.robots_nofollow ?? false,
        is_published: props.websiteData?.is_published ?? false,
        published_at: props.websiteData?.published_at ?? '',
        back_url: props.backUrl,
        translations: props.languages.map((language) => {
            const existing = translationLookup.get(language.code);

            return {
                locale: language.code,
                page_title:
                    existing?.page_title ??
                    (language.code === props.defaultLocale
                        ? props.entityTitle
                        : ''),
                meta_title: existing?.meta_title ?? '',
                meta_description: existing?.meta_description ?? '',
                og_title: existing?.og_title ?? '',
                og_description: existing?.og_description ?? '',
                excerpt: existing?.excerpt ?? '',
            };
        }),
    };
};

const form = useForm<FormState>(buildFormState()) as any;

const modalOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const resetFormState = () => {
    const nextState = buildFormState();

    form.defaults(nextState);
    form.reset();
    form.clearErrors();

    activeLocale.value = props.defaultLocale || props.languages[0]?.code || '';
};

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            resetFormState();
        }
    },
);

const resolveTranslation = (locale: string): FormTranslationState => {
    let translation = form.translations.find(
        (entry: { locale: string }) => entry.locale === locale,
    );

    if (!translation) {
        translation = {
            locale,
            page_title: '',
            meta_title: '',
            meta_description: '',
            og_title: '',
            og_description: '',
            excerpt: '',
        };

        form.translations.push(translation);
    }

    return translation;
};

const translationErrorFor = (
    locale: string,
    field: keyof Omit<FormTranslationState, 'locale'>,
): string | undefined => {
    const index = form.translations.findIndex(
        (entry: { locale: string }) => entry.locale === locale,
    );

    if (index < 0) {
        return undefined;
    }

    return form.errors[
        `translations.${index}.${field}` as keyof typeof form.errors
    ] as string | undefined;
};

const submit = () => {
    if (!props.entityId) {
        return;
    }

    form.patch(
        websiteDataRoutes.update({
            entityType: props.entityType,
            entityId: props.entityId,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                showDiscardConfirmation.value = false;
                emit('update:open', false);
            },
        },
    );
};
</script>

<template>
    <ModalForm
        v-model:open="modalOpen"
        v-model:showDiscardConfirmation="showDiscardConfirmation"
        title="Edit website data"
        :description="`Update SEO and public website metadata for ${entityLabel.toLowerCase()} ${entityTitle}.`"
        :dirty="form.isDirty"
        :processing="form.processing"
        save-label="Save"
        close-label="Close"
        max-width-class="sm:max-w-4xl"
        @save="submit"
    >
        <div class="space-y-4 pb-2">
            <Heading
                title="Page settings"
                variant="small"
                description="Canonical URL, social image, robots directives, and publish state."
            />

            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-2 md:col-span-2">
                    <Label for="website-canonical-url">Canonical URL</Label>
                    <Input
                        id="website-canonical-url"
                        v-model="form.canonical_url"
                        placeholder="https://example.com/blog/article-slug"
                    />
                    <InputError :message="form.errors.canonical_url" />
                </div>

                <div class="grid gap-2 md:col-span-2">
                    <Label for="website-social-image-url"
                        >Social image URL</Label
                    >
                    <Input
                        id="website-social-image-url"
                        v-model="form.social_image_url"
                        placeholder="https://example.com/images/og-image.jpg"
                    />
                    <InputError :message="form.errors.social_image_url" />
                </div>

                <div class="grid gap-2">
                    <Label for="website-published-at">Publish date</Label>
                    <Input
                        id="website-published-at"
                        v-model="form.published_at"
                        type="datetime-local"
                    />
                    <InputError :message="form.errors.published_at" />
                </div>

                <div class="grid gap-2">
                    <Label class="mb-1">Publish status</Label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input
                            v-model="form.is_published"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        <span>Published on website</span>
                    </label>
                </div>

                <div class="grid gap-2">
                    <Label class="mb-1">Robots indexing</Label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input
                            v-model="form.robots_noindex"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        <span>Noindex</span>
                    </label>
                </div>

                <div class="grid gap-2">
                    <Label class="mb-1">Robots crawling</Label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input
                            v-model="form.robots_nofollow"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        <span>Nofollow</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="space-y-4 pt-2">
            <Heading
                title="Localized SEO content"
                variant="small"
                description="Manage multilingual page titles, meta tags, Open Graph content, and public excerpt."
            />

            <TranslationTabs
                v-if="languages.length > 0"
                v-model="activeLocale"
                :languages="languages"
            >
                <template #default="{ language }">
                    <div class="grid gap-4">
                        <div class="grid gap-2">
                            <Label :for="`website-page-title-${language.code}`">
                                Page title
                            </Label>
                            <Input
                                :id="`website-page-title-${language.code}`"
                                v-model="
                                    resolveTranslation(language.code).page_title
                                "
                                placeholder="Website page title"
                            />
                            <InputError
                                :message="
                                    translationErrorFor(
                                        language.code,
                                        'page_title',
                                    )
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`website-meta-title-${language.code}`">
                                Meta title
                            </Label>
                            <Input
                                :id="`website-meta-title-${language.code}`"
                                v-model="
                                    resolveTranslation(language.code).meta_title
                                "
                                placeholder="SEO meta title"
                            />
                            <InputError
                                :message="
                                    translationErrorFor(
                                        language.code,
                                        'meta_title',
                                    )
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label
                                :for="`website-meta-description-${language.code}`"
                            >
                                Meta description
                            </Label>
                            <textarea
                                :id="`website-meta-description-${language.code}`"
                                v-model="
                                    resolveTranslation(language.code)
                                        .meta_description
                                "
                                rows="3"
                                class="rounded-md border bg-background px-3 py-2 text-sm"
                                placeholder="SEO meta description"
                            />
                            <InputError
                                :message="
                                    translationErrorFor(
                                        language.code,
                                        'meta_description',
                                    )
                                "
                            />
                        </div>

                        <div class="grid gap-2 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label
                                    :for="`website-og-title-${language.code}`"
                                >
                                    Open Graph title
                                </Label>
                                <Input
                                    :id="`website-og-title-${language.code}`"
                                    v-model="
                                        resolveTranslation(language.code)
                                            .og_title
                                    "
                                    placeholder="Social preview title"
                                />
                                <InputError
                                    :message="
                                        translationErrorFor(
                                            language.code,
                                            'og_title',
                                        )
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label
                                    :for="`website-excerpt-${language.code}`"
                                >
                                    Website excerpt
                                </Label>
                                <Input
                                    :id="`website-excerpt-${language.code}`"
                                    v-model="
                                        resolveTranslation(language.code)
                                            .excerpt
                                    "
                                    placeholder="Short public summary"
                                />
                                <InputError
                                    :message="
                                        translationErrorFor(
                                            language.code,
                                            'excerpt',
                                        )
                                    "
                                />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label
                                :for="`website-og-description-${language.code}`"
                            >
                                Open Graph description
                            </Label>
                            <textarea
                                :id="`website-og-description-${language.code}`"
                                v-model="
                                    resolveTranslation(language.code)
                                        .og_description
                                "
                                rows="3"
                                class="rounded-md border bg-background px-3 py-2 text-sm"
                                placeholder="Social preview description"
                            />
                            <InputError
                                :message="
                                    translationErrorFor(
                                        language.code,
                                        'og_description',
                                    )
                                "
                            />
                        </div>
                    </div>
                </template>
            </TranslationTabs>

            <InputError :message="form.errors.translations" />
        </div>
    </ModalForm>
</template>
