<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import TranslationTabs from '@/components/forms/TranslationTabs.vue';
import { Button } from '@/components/ui/button';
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

type TranslationState = {
    locale: string;
    page_title: string | null;
    meta_title: string | null;
    meta_description: string | null;
    og_title: string | null;
    og_description: string | null;
    excerpt: string | null;
};

const props = defineProps<{
    entity: {
        type: string;
        id: number;
        title: string;
        label: string;
        back_url: string;
    };
    website_data: {
        canonical_url: string | null;
        social_image_url: string | null;
        robots_noindex: boolean;
        robots_nofollow: boolean;
        is_published: boolean;
        published_at: string | null;
        translations: TranslationState[];
    };
    languages: LanguageOption[];
    default_locale: string;
}>();

const activeLocale = ref(props.default_locale);

const websiteForm = useForm({
    canonical_url: props.website_data.canonical_url ?? '',
    social_image_url: props.website_data.social_image_url ?? '',
    robots_noindex: props.website_data.robots_noindex,
    robots_nofollow: props.website_data.robots_nofollow,
    is_published: props.website_data.is_published,
    published_at: props.website_data.published_at ?? '',
    back_url: props.entity.back_url,
    translations: props.website_data.translations.map((translation) => ({
        locale: translation.locale,
        page_title: translation.page_title ?? '',
        meta_title: translation.meta_title ?? '',
        meta_description: translation.meta_description ?? '',
        og_title: translation.og_title ?? '',
        og_description: translation.og_description ?? '',
        excerpt: translation.excerpt ?? '',
    })),
}) as any;

const getTranslation = (locale: string) => {
    let translation = websiteForm.translations.find(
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

        websiteForm.translations.push(translation);
    }

    return translation;
};

const submit = () => {
    websiteForm.patch(
        websiteDataRoutes.update({
            entityType: props.entity.type,
            entityId: props.entity.id,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const translationErrorFor = (
    locale: string,
    field: string,
): string | undefined => {
    const index = websiteForm.translations.findIndex(
        (entry: { locale: string }) => entry.locale === locale,
    );

    if (index < 0) {
        return undefined;
    }

    return websiteForm.errors[
        `translations.${index}.${field}` as keyof typeof websiteForm.errors
    ] as string | undefined;
};
</script>

<template>
    <Head :title="`Website data — ${entity.title}`" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="Website data"
            :description="`Manage SEO and website metadata for this ${entity.label.toLowerCase()}.`"
            :back-href="entity.back_url"
        />

        <div class="rounded-md border bg-muted/30 p-4">
            <p class="text-sm text-muted-foreground">Editing</p>
            <p class="text-base font-semibold">{{ entity.title }}</p>
            <p class="text-sm text-muted-foreground">{{ entity.label }}</p>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <div class="space-y-4 rounded-md border p-4">
                <Heading
                    title="Page settings"
                    variant="small"
                    description="Canonical URL, social preview image, robots directives, and publish status."
                />

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="grid gap-2 md:col-span-2">
                        <Label for="canonical_url">Canonical URL</Label>
                        <Input
                            id="canonical_url"
                            v-model="websiteForm.canonical_url"
                            placeholder="https://example.com/blog/article-slug"
                        />
                        <InputError
                            :message="websiteForm.errors.canonical_url"
                        />
                    </div>

                    <div class="grid gap-2 md:col-span-2">
                        <Label for="social_image_url">Social image URL</Label>
                        <Input
                            id="social_image_url"
                            v-model="websiteForm.social_image_url"
                            placeholder="https://example.com/images/og-image.jpg"
                        />
                        <InputError
                            :message="websiteForm.errors.social_image_url"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="published_at">Publish date</Label>
                        <Input
                            id="published_at"
                            v-model="websiteForm.published_at"
                            type="datetime-local"
                        />
                        <InputError
                            :message="websiteForm.errors.published_at"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label class="mb-1">Publish status</Label>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input
                                v-model="websiteForm.is_published"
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
                                v-model="websiteForm.robots_noindex"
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
                                v-model="websiteForm.robots_nofollow"
                                type="checkbox"
                                class="h-4 w-4"
                            />
                            <span>Nofollow</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="space-y-4 rounded-md border p-4">
                <Heading
                    title="Localized SEO content"
                    variant="small"
                    description="Maintain multilingual page title, meta tags, Open Graph content, and short page excerpt."
                />

                <TranslationTabs
                    v-if="languages.length > 0"
                    :languages="languages"
                    v-model="activeLocale"
                >
                    <template #default="{ language }">
                        <div class="grid gap-4">
                            <div class="grid gap-2">
                                <Label :for="`page-title-${language.code}`">
                                    Page title
                                </Label>
                                <Input
                                    :id="`page-title-${language.code}`"
                                    v-model="
                                        getTranslation(language.code).page_title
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
                                <Label :for="`meta-title-${language.code}`">
                                    Meta title
                                </Label>
                                <Input
                                    :id="`meta-title-${language.code}`"
                                    v-model="
                                        getTranslation(language.code).meta_title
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
                                    :for="`meta-description-${language.code}`"
                                >
                                    Meta description
                                </Label>
                                <textarea
                                    :id="`meta-description-${language.code}`"
                                    v-model="
                                        getTranslation(language.code)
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
                                    <Label :for="`og-title-${language.code}`">
                                        Open Graph title
                                    </Label>
                                    <Input
                                        :id="`og-title-${language.code}`"
                                        v-model="
                                            getTranslation(language.code)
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
                                    <Label :for="`excerpt-${language.code}`">
                                        Website excerpt
                                    </Label>
                                    <Input
                                        :id="`excerpt-${language.code}`"
                                        v-model="
                                            getTranslation(language.code)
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
                                <Label :for="`og-description-${language.code}`">
                                    Open Graph description
                                </Label>
                                <textarea
                                    :id="`og-description-${language.code}`"
                                    v-model="
                                        getTranslation(language.code)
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

                <InputError :message="websiteForm.errors.translations" />
            </div>

            <div class="flex items-center justify-end gap-3">
                <Button type="button" variant="outline" as-child>
                    <Link :href="entity.back_url">Cancel</Link>
                </Button>

                <Button type="submit" :disabled="websiteForm.processing">
                    Save website data
                </Button>
            </div>
        </form>
    </div>
</template>
