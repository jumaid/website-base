<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import TranslationTabs from '@/components/forms/TranslationTabs.vue';
import RichTextEditor from '@/components/forms/RichTextEditor.vue';
import InputError from '@/components/InputError.vue';
import AutoTranslateButton from '@/components/management/cms/AutoTranslateButton.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CmsLanguage } from '@/types';

export type TranslatableField = {
    key: string;
    label: string;
    type?: 'input' | 'textarea' | 'richtext';
    rows?: number;
    placeholder?: string;
};

type TranslationRow = { locale: string } & Record<string, string>;

const props = withDefaults(
    defineProps<{
        idPrefix: string;
        fields: TranslatableField[];
        /** Form translation rows (one per language); edited in place. */
        translations: TranslationRow[];
        languages: CmsLanguage[];
        defaultLocale: string;
        errors?: Partial<Record<string, string>>;
        autoTranslateEnabled?: boolean;
    }>(),
    {
        errors: () => ({}),
        autoTranslateEnabled: false,
    },
);

const activeLocale = ref(props.defaultLocale);

watch(
    () => props.defaultLocale,
    (locale) => {
        activeLocale.value = locale;
    },
);

const emptyRow = (locale: string): TranslationRow => {
    const row: TranslationRow = { locale };
    props.fields.forEach((field) => {
        row[field.key] = '';
    });

    return row;
};

const rowFor = (locale: string): TranslationRow => {
    const existing = props.translations.find((row) => row.locale === locale);

    if (existing) {
        return existing;
    }

    const created = emptyRow(locale);
    // eslint-disable-next-line vue/no-mutating-props
    props.translations.push(created);

    return created;
};

const rowIndex = (locale: string) =>
    props.translations.findIndex((row) => row.locale === locale);

const errorFor = (locale: string, key: string): string | undefined =>
    props.errors[`translations.${rowIndex(locale)}.${key}`] ??
    (locale === props.defaultLocale ? props.errors[key] : undefined);

const sourceFields = () => {
    const source = rowFor(props.defaultLocale);

    return Object.fromEntries(
        props.fields.map((field) => [field.key, source[field.key] ?? '']),
    );
};

const applyTranslation = (
    locale: string,
    translated: Record<string, string | null>,
) => {
    const row = rowFor(locale);
    props.fields.forEach((field) => {
        const value = translated[field.key];

        if (typeof value === 'string' && value !== '') {
            row[field.key] = value;
        }
    });
};

const defaultLanguageName = computed(
    () =>
        props.languages.find(
            (language) => language.code === props.defaultLocale,
        )?.name ?? props.defaultLocale,
);
</script>

<template>
    <div class="rounded-md border p-3">
        <TranslationTabs v-model="activeLocale" :languages="languages">
            <template #default="{ language }">
                <div class="grid gap-4">
                    <AutoTranslateButton
                        v-if="
                            autoTranslateEnabled &&
                            language.code !== defaultLocale
                        "
                        :source-locale="defaultLocale"
                        :target-locale="language.code"
                        :source-fields="sourceFields"
                        @translated="applyTranslation(language.code, $event)"
                    />
                    <p
                        v-else-if="language.code !== defaultLocale"
                        class="text-xs text-muted-foreground"
                    >
                        Leave blank to fall back to {{ defaultLanguageName }}.
                    </p>

                    <div
                        v-for="field in fields"
                        :key="field.key"
                        class="grid gap-2"
                    >
                        <Label
                            :for="`${idPrefix}-${field.key}-${language.code}`"
                        >
                            {{ field.label }} ({{ language.code }})
                        </Label>
                        <RichTextEditor
                            v-if="field.type === 'richtext'"
                            :id="`${idPrefix}-${field.key}-${language.code}`"
                            v-model="rowFor(language.code)[field.key]"
                            :rtl="language.is_rtl"
                        />
                        <textarea
                            v-else-if="field.type === 'textarea'"
                            :id="`${idPrefix}-${field.key}-${language.code}`"
                            v-model="rowFor(language.code)[field.key]"
                            :rows="field.rows ?? 3"
                            :placeholder="field.placeholder"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                        <Input
                            v-else
                            :id="`${idPrefix}-${field.key}-${language.code}`"
                            v-model="rowFor(language.code)[field.key]"
                            :placeholder="field.placeholder"
                        />
                        <InputError
                            :message="errorFor(language.code, field.key)"
                        />
                    </div>
                </div>
            </template>
        </TranslationTabs>
    </div>
</template>
