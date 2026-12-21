<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import MultiSelectChips from '@/components/forms/MultiSelectChips.vue';
import TranslatableFieldsTabs from '@/components/forms/TranslatableFieldsTabs.vue';
import InputError from '@/components/InputError.vue';
import ContentStatusFields from '@/components/management/cms/ContentStatusFields.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { slugify } from '@/lib/slug';
import {
    buildTranslationRows,
    defaultTranslationValue,
    languagesOrDefault,
} from '@/lib/translations';
import cmsArticles from '@/routes/cms/articles';
import type {
    ArticleItem,
    ArticleType,
    CmsLanguage,
    ContentStatus,
    ContentStatusOption,
    SelectOption,
} from '@/types';

const CONTENT_FIELDS = ['title', 'summary', 'body'] as const;

const props = defineProps<{
    open: boolean;
    article?: ArticleItem | null;
    languages: CmsLanguage[];
    defaultLocale: string;
    statusOptions: ContentStatusOption[];
    typeOptions: Array<{ value: ArticleType; label: string }>;
    categoryOptions: SelectOption[];
    tagOptions: SelectOption[];
    canApprove: boolean;
    autoTranslateEnabled: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const isEditMode = computed(() => Boolean(props.article));
const languages = computed(() => languagesOrDefault(props.languages));

const buildDefaults = () => ({
    slug: props.article?.slug ?? '',
    article_type: (props.article?.article_type ?? 'article') as ArticleType,
    content_category_id: props.article?.content_category_id ?? null,
    tag_ids: [...(props.article?.tag_ids ?? [])] as number[],
    video_url: props.article?.video_url ?? '',
    is_featured: props.article?.is_featured ?? false,
    title: props.article?.title ?? '',
    summary: props.article?.summary ?? '',
    body: props.article?.body ?? '',
    status: (props.article?.status ?? 'draft') as ContentStatus,
    published_at: props.article?.published_at?.slice(0, 16) ?? '',
    translations: buildTranslationRows(
        languages.value,
        props.defaultLocale,
        CONTENT_FIELDS,
        props.article?.translations ?? [],
        props.article ?? {},
    ),
});

const form = useForm(buildDefaults());

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.defaults(buildDefaults());
            form.reset();
            form.clearErrors();
        }
    },
);

const videoUrlLabel = computed(() =>
    form.article_type === 'video' ? 'Video URL' : 'Video URL (optional)',
);

const generateSlug = () => {
    form.slug = slugify(
        defaultTranslationValue(
            form.translations,
            props.defaultLocale,
            'title',
        ),
    );
};

const submit = () => {
    form.title = defaultTranslationValue(
        form.translations,
        props.defaultLocale,
        'title',
    );

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
            emit('saved');
        },
    };

    if (isEditMode.value && props.article) {
        form.patch(
            cmsArticles.update({ article: props.article.id }).url,
            options,
        );

        return;
    }

    form.post(cmsArticles.store().url, options);
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="isEditMode ? 'Edit article' : 'Create article'"
        :description="
            isEditMode
                ? `Update ${article?.title ?? 'selected'} article.`
                : 'Create a blog article, tutorial, video or story for the website.'
        "
        save-label="Save"
        max-width-class="sm:max-w-4xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="article-type">Type</Label>
                <select
                    id="article-type"
                    v-model="form.article_type"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="option in typeOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="form.errors.article_type" />
            </div>

            <div class="grid gap-2">
                <Label for="article-slug">Slug</Label>
                <div class="flex items-center gap-2">
                    <Input id="article-slug" v-model="form.slug" readonly />
                    <Button
                        type="button"
                        variant="outline"
                        @click="generateSlug"
                    >
                        Generate
                    </Button>
                </div>
                <InputError :message="form.errors.slug" />
            </div>

            <div class="grid gap-2">
                <Label>Category</Label>
                <LiveSearchSelect
                    v-model="form.content_category_id"
                    :options="categoryOptions"
                    placeholder="No category"
                    clearable
                />
                <InputError :message="form.errors.content_category_id" />
            </div>

            <div class="grid gap-2">
                <Label>Tags</Label>
                <MultiSelectChips
                    v-model="form.tag_ids"
                    :options="tagOptions"
                    placeholder="Add a tag"
                    empty-text="No more tags. Create tags under Website → Tags."
                />
                <InputError :message="form.errors.tag_ids" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="article-video-url">{{ videoUrlLabel }}</Label>
                <Input
                    id="article-video-url"
                    v-model="form.video_url"
                    type="url"
                    placeholder="YouTube or Vimeo link"
                />
                <InputError :message="form.errors.video_url" />
            </div>

            <ContentStatusFields
                v-model:status="form.status"
                v-model:published-at="form.published_at"
                id-prefix="article"
                :status-options="statusOptions"
                :allowed-statuses="article?.allowed_statuses ?? null"
                :current-status="article?.status ?? null"
                :can-approve="canApprove"
                :status-error="form.errors.status"
                :published-at-error="form.errors.published_at"
            />

            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input
                    v-model="form.is_featured"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Feature on the website (homepage and blog highlights)
            </label>

            <div class="grid gap-2 sm:col-span-2">
                <Label>Content</Label>
                <TranslatableFieldsTabs
                    id-prefix="article"
                    :fields="[
                        { key: 'title', label: 'Title' },
                        { key: 'summary', label: 'Summary', type: 'textarea' },
                        {
                            key: 'body',
                            label: 'Body',
                            type: 'richtext',
                        },
                    ]"
                    :translations="form.translations"
                    :languages="languages"
                    :default-locale="defaultLocale"
                    :errors="form.errors"
                    :auto-translate-enabled="autoTranslateEnabled"
                />
            </div>
        </div>
    </ModalForm>
</template>
