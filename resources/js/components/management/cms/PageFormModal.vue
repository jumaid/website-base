<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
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
import cmsPages from '@/routes/cms/pages';
import type {
    CmsLanguage,
    ContentItem,
    ContentStatus,
    ContentStatusOption,
} from '@/types';

const CONTENT_FIELDS = ['title', 'summary', 'body'] as const;

const props = defineProps<{
    open: boolean;
    pageItem?: ContentItem | null;
    languages: CmsLanguage[];
    defaultLocale: string;
    statusOptions: ContentStatusOption[];
    canApprove: boolean;
    autoTranslateEnabled: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const isEditMode = computed(() => Boolean(props.pageItem));
const languages = computed(() => languagesOrDefault(props.languages));

const buildDefaults = () => ({
    slug: props.pageItem?.slug ?? '',
    title: props.pageItem?.title ?? '',
    summary: props.pageItem?.summary ?? '',
    body: props.pageItem?.body ?? '',
    status: (props.pageItem?.status ?? 'draft') as ContentStatus,
    published_at: props.pageItem?.published_at?.slice(0, 16) ?? '',
    translations: buildTranslationRows(
        languages.value,
        props.defaultLocale,
        CONTENT_FIELDS,
        props.pageItem?.translations ?? [],
        props.pageItem ?? {},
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

    if (isEditMode.value && props.pageItem) {
        form.patch(cmsPages.update({ page: props.pageItem.id }).url, options);

        return;
    }

    form.post(cmsPages.store().url, options);
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="isEditMode ? 'Edit page' : 'Create page'"
        :description="
            isEditMode
                ? `Update ${pageItem?.title ?? 'selected'} page content.`
                : 'Create a multilingual page for the public website.'
        "
        save-label="Save"
        max-width-class="sm:max-w-4xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="page-slug">Slug</Label>
                <div class="flex items-center gap-2">
                    <Input id="page-slug" v-model="form.slug" readonly />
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

            <ContentStatusFields
                v-model:status="form.status"
                v-model:published-at="form.published_at"
                id-prefix="page"
                :status-options="statusOptions"
                :allowed-statuses="pageItem?.allowed_statuses ?? null"
                :current-status="pageItem?.status ?? null"
                :can-approve="canApprove"
                :status-error="form.errors.status"
                :published-at-error="form.errors.published_at"
            />

            <div class="grid gap-2 sm:col-span-2">
                <Label>Content</Label>
                <TranslatableFieldsTabs
                    id-prefix="page"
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
