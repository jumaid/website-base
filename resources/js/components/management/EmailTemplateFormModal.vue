<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import TranslatableFieldsTabs from '@/components/forms/TranslatableFieldsTabs.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { buildTranslationRows, languagesOrDefault } from '@/lib/translations';
import emailTemplates from '@/routes/email-templates';
import type { CmsLanguage, EmailTemplateDetail } from '@/types';

/**
 * Edit a transactional email's subject and body per language (§3.6). Placeholders such as {{ order_number }} are
 * kept as typed; auto-translate leaves them untouched.
 */
const props = defineProps<{
    open: boolean;
    template: EmailTemplateDetail;
    languages: CmsLanguage[];
    defaultLocale: string;
    autoTranslateEnabled: boolean;
}>();

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const TRANSLATABLE_FIELDS = ['subject', 'body'] as const;

const languageOptions = computed(() => languagesOrDefault(props.languages));

const buildDefaults = () => ({
    is_enabled: props.template.is_enabled,
    translations: buildTranslationRows(
        languageOptions.value,
        props.defaultLocale,
        TRANSLATABLE_FIELDS,
        props.template.translations,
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

const placeholderToken = (name: string) => `{{ ${name} }}`;

const submit = () => {
    form.patch(emailTemplates.update({ templateKey: props.template.key }).url, {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="`Edit email: ${template.name}`"
        description="Write the default language first. Other languages fall back to it when left empty."
        max-width-class="sm:max-w-4xl"
        @update:open="emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4">
            <label
                v-if="!template.always_enabled"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="form.is_enabled"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Send this email
            </label>

            <div class="rounded-md bg-muted/50 p-3 text-xs">
                <p class="mb-2 font-medium">
                    Placeholders. Type them exactly, including the braces:
                </p>
                <ul class="flex flex-wrap gap-1.5">
                    <li
                        v-for="placeholder in template.placeholders"
                        :key="placeholder.name"
                        :title="placeholder.description"
                        class="rounded border bg-background px-1.5 py-0.5 font-mono"
                        v-text="placeholderToken(placeholder.name)"
                    />
                </ul>
            </div>

            <TranslatableFieldsTabs
                id-prefix="email-template"
                :fields="[
                    { key: 'subject', label: 'Subject' },
                    { key: 'body', label: 'Body', type: 'richtext' },
                ]"
                :translations="form.translations"
                :languages="languageOptions"
                :default-locale="defaultLocale"
                :errors="form.errors"
                :auto-translate-enabled="autoTranslateEnabled"
            />
        </div>
    </ModalForm>
</template>
