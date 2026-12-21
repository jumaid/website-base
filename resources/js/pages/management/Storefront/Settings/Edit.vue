<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import StorefrontSettingsForm from '@/components/management/storefront/StorefrontSettingsForm.vue';
import storefrontSettings from '@/routes/storefront/settings';
import type { CmsFormProps, StorefrontSettingsState } from '@/types';

defineProps<
    CmsFormProps & {
        settings: StorefrontSettingsState;
        can_manage: boolean;
    }
>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Storefront settings', href: storefrontSettings.edit() },
        ],
    },
});
</script>

<template>
    <Head title="Storefront settings" />

    <div class="space-y-6 p-4">
        <Heading
            title="Storefront settings"
            description="Site-wide details shown on every page: logo, announcement bar, footer text and contact links. Page content is edited in the website builder."
        />

        <StorefrontSettingsForm
            :settings="settings"
            :languages="languages"
            :default-locale="default_locale"
            :auto-translate-enabled="auto_translate_enabled"
            :can-manage="can_manage"
        />
    </div>
</template>
