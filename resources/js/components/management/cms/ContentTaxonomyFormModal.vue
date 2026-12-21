<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import TranslatableFieldsTabs, {
    type TranslatableField,
} from '@/components/forms/TranslatableFieldsTabs.vue';
import InputError from '@/components/InputError.vue';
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
import cmsTaxonomies from '@/routes/cms/taxonomies';
import type { CmsLanguage, ContentTaxonomy, ContentTaxonomyRow } from '@/types';

const props = defineProps<{
    open: boolean;
    taxonomy: ContentTaxonomy;
    record?: ContentTaxonomyRow | null;
    languages: CmsLanguage[];
    defaultLocale: string;
    autoTranslateEnabled: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isCategory = computed(() => props.taxonomy === 'categories');
const isEditMode = computed(() => Boolean(props.record));
const languages = computed(() => languagesOrDefault(props.languages));
const noun = computed(() => (isCategory.value ? 'category' : 'tag'));

const fields = computed<TranslatableField[]>(() =>
    isCategory.value
        ? [
              { key: 'name', label: 'Name' },
              { key: 'description', label: 'Description', type: 'textarea' },
          ]
        : [{ key: 'name', label: 'Name' }],
);

const buildDefaults = () => ({
    slug: props.record?.slug ?? '',
    name: props.record?.name ?? '',
    description: props.record?.description ?? '',
    translations: buildTranslationRows(
        languages.value,
        props.defaultLocale,
        ['name', 'description'] as const,
        props.record?.translations ?? [],
        props.record ?? {},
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
        defaultTranslationValue(form.translations, props.defaultLocale, 'name'),
    );
};

const submit = () => {
    form.name = defaultTranslationValue(
        form.translations,
        props.defaultLocale,
        'name',
    );

    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.record) {
        form.patch(
            cmsTaxonomies.update({
                taxonomy: props.taxonomy,
                record: props.record.id,
            }).url,
            options,
        );

        return;
    }

    form.post(cmsTaxonomies.store({ taxonomy: props.taxonomy }).url, options);
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="isEditMode ? `Edit ${noun}` : `Create ${noun}`"
        :description="`Names are shown on the public website in each language.`"
        save-label="Save"
        max-width-class="sm:max-w-2xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="taxonomy-slug">Slug</Label>
                <div class="flex items-center gap-2">
                    <Input id="taxonomy-slug" v-model="form.slug" readonly />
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

            <TranslatableFieldsTabs
                id-prefix="taxonomy"
                :fields="fields"
                :translations="form.translations"
                :languages="languages"
                :default-locale="defaultLocale"
                :errors="form.errors"
                :auto-translate-enabled="autoTranslateEnabled"
            />
        </div>
    </ModalForm>
</template>
