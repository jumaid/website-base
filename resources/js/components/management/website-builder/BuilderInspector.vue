<script setup lang="ts">
import { computed } from 'vue';
import BuilderFieldsForm from '@/components/management/website-builder/BuilderFieldsForm.vue';
import AutoTranslateButton from '@/components/management/cms/AutoTranslateButton.vue';
import { applyFlatTranslation, flattenTranslation } from '@/lib/websiteBuilder';
import type {
    BuilderFieldDefinition,
    LayoutSection,
    RecordOptions,
} from '@/lib/websiteBuilder';
import type { CmsLanguage } from '@/types';

/** Settings panel for the selected section (with visibility and auto-translate), slot or template. */
const props = defineProps<{
    title: string;
    description?: string;
    fields: BuilderFieldDefinition[];
    values: Record<string, any>;
    section?: LayoutSection | null;
    locale: string;
    defaultLocale: string;
    languages: CmsLanguage[];
    options: RecordOptions;
    errors: Record<string, string>;
    errorPath: string;
    autoTranslateEnabled: boolean;
}>();

const language = computed(() =>
    props.languages.find((item) => item.code === props.locale),
);

const hasTranslatable = computed(() =>
    props.fields.some(
        (field) =>
            field.translatable ||
            (field.fields ?? []).some((sub) => sub.translatable),
    ),
);

const sourceFields = () =>
    flattenTranslation(
        props.fields,
        props.section?.translations[props.defaultLocale],
    );

const applyTranslation = (flat: Record<string, string | null>) => {
    if (!props.section) {
        return;
    }

    // eslint-disable-next-line vue/no-mutating-props
    props.section.translations[props.locale] ??= {};
    applyFlatTranslation(props.section.translations[props.locale], flat);
};
</script>

<template>
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-semibold">{{ title }}</h2>
            <p v-if="description" class="text-xs text-muted-foreground">
                {{ description }}
            </p>
        </div>

        <div
            v-if="section && hasTranslatable"
            class="rounded-md bg-muted/50 p-2 text-xs text-muted-foreground"
        >
            Editing text in <strong>{{ language?.name ?? locale }}</strong
            >.
            <template v-if="locale !== defaultLocale"
                >Blank fields fall back to {{ defaultLocale }}.</template
            >
            <AutoTranslateButton
                v-if="autoTranslateEnabled && locale !== defaultLocale"
                class="mt-2"
                :source-locale="defaultLocale"
                :target-locale="locale"
                :source-fields="sourceFields"
                @translated="applyTranslation"
            />
        </div>

        <BuilderFieldsForm
            :id-prefix="section?.id ?? errorPath"
            :fields="fields"
            :values="values"
            :translations="section?.translations ?? null"
            :locale="locale"
            :language="language"
            :options="options"
            :errors="errors"
            :error-path="errorPath"
        />

        <p v-if="fields.length === 0" class="text-xs text-muted-foreground">
            This part has no settings.
        </p>

        <div v-if="section" class="space-y-2 border-t pt-4">
            <p
                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                Visibility
            </p>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="section.visibility.desktop"
                    type="checkbox"
                    class="size-4"
                />
                Show on desktop
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="section.visibility.mobile"
                    type="checkbox"
                    class="size-4"
                />
                Show on mobile
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="section.visibility.hidden"
                    type="checkbox"
                    class="size-4"
                />
                Hide this section
            </label>
        </div>
    </div>
</template>
