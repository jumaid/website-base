<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import TranslatableFieldsTabs from '@/components/forms/TranslatableFieldsTabs.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import MediaPickerField from '@/components/management/media/MediaPickerField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { buildTranslationRows, languagesOrDefault } from '@/lib/translations';
import { cn } from '@/lib/utils';
import storefrontNavigation from '@/routes/storefront/navigation';
import storefrontSettings from '@/routes/storefront/settings';
import type {
    CmsLanguage,
    PickedImage,
    StorefrontSettingsState,
} from '@/types';

/**
 * Site-wide storefront settings (global sections): header logo, announcement bar, footer text and contact links.
 * Used by the storefront settings page and the website builder's global sections panel.
 */
const props = withDefaults(
    defineProps<{
        settings: StorefrontSettingsState;
        languages: CmsLanguage[];
        defaultLocale: string;
        autoTranslateEnabled: boolean;
        canManage: boolean;
        /** Single-column layout for the builder side panel. */
        compact?: boolean;
    }>(),
    { compact: false },
);

const emit = defineEmits<{ saved: [] }>();

const TRANSLATABLE_FIELDS = ['announcement_text', 'footer_about'] as const;

const languageOptions = computed(() => languagesOrDefault(props.languages));

const form = useForm({
    announcement_enabled: props.settings.announcement_enabled,
    logo_url: props.settings.logo_url ?? '',
    header_sticky: props.settings.header_sticky ?? true,
    contact_email: props.settings.contact_email ?? '',
    contact_phone: props.settings.contact_phone ?? '',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    instagram_url: props.settings.instagram_url ?? '',
    facebook_url: props.settings.facebook_url ?? '',
    tiktok_url: props.settings.tiktok_url ?? '',
    translations: buildTranslationRows(
        languageOptions.value,
        props.defaultLocale,
        TRANSLATABLE_FIELDS,
        props.settings.translations,
    ),
});

const logo = computed<PickedImage | null>({
    get: () =>
        form.logo_url ? { url: form.logo_url, alt: '', media_id: null } : null,
    set: (value) => {
        form.logo_url = value?.url ?? '';
    },
});

const submit = () => {
    form.patch(storefrontSettings.update().url, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('saved'),
    });
};

const contactFields = [
    { key: 'contact_email', label: 'Contact email', type: 'email' },
    { key: 'contact_phone', label: 'Phone', type: 'tel' },
    { key: 'whatsapp_number', label: 'WhatsApp number', type: 'tel' },
    { key: 'instagram_url', label: 'Instagram URL', type: 'url' },
    { key: 'facebook_url', label: 'Facebook URL', type: 'url' },
    { key: 'tiktok_url', label: 'TikTok URL', type: 'url' },
] as const;

defineExpose({ isDirty: computed(() => form.isDirty) });
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <section class="space-y-4 rounded-md border p-4">
            <Heading
                variant="small"
                title="Header"
                description="Logo and header behaviour on every page."
            />
            <div class="grid gap-2">
                <Label>Logo</Label>
                <MediaPickerField v-model="logo" :with-alt="false" />
                <p class="text-xs text-muted-foreground">
                    Leave empty to use the business logo or name.
                </p>
                <InputError :message="form.errors.logo_url" />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.header_sticky"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Keep the header visible while scrolling
            </label>
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <Heading
                variant="small"
                title="Announcement & footer"
                description="Announcement bar above the header and the short text in the footer, in each language."
            />

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.announcement_enabled"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Show the announcement bar
            </label>

            <TranslatableFieldsTabs
                id-prefix="storefront"
                :fields="[
                    {
                        key: 'announcement_text',
                        label: 'Announcement text',
                        placeholder: 'Our new website is live',
                    },
                    {
                        key: 'footer_about',
                        label: 'Footer about text',
                        type: 'textarea',
                    },
                ]"
                :translations="form.translations"
                :languages="languageOptions"
                :default-locale="defaultLocale"
                :errors="form.errors"
                :auto-translate-enabled="autoTranslateEnabled"
            />
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <Heading
                variant="small"
                title="Contact & social"
                description="Shown in the website footer."
            />
            <div
                :class="
                    cn(
                        'grid gap-4',
                        !compact && 'sm:grid-cols-2 lg:grid-cols-3',
                    )
                "
            >
                <div
                    v-for="field in contactFields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <Label :for="`storefront-${field.key}`">{{
                        field.label
                    }}</Label>
                    <Input
                        :id="`storefront-${field.key}`"
                        v-model="form[field.key]"
                        :type="field.type"
                    />
                    <InputError :message="form.errors[field.key]" />
                </div>
            </div>
            <p class="text-xs text-muted-foreground">
                Header and footer links are managed under
                <Link
                    :href="storefrontNavigation.index().url"
                    class="text-primary hover:underline"
                    >Navigation menus</Link
                >.
            </p>
        </section>

        <div class="flex justify-end">
            <Button type="submit" :disabled="!canManage || form.processing"
                >Save settings</Button
            >
        </div>
    </form>
</template>
