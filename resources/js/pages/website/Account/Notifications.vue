<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import NotificationPreferencesForm from '@/components/notifications/NotificationPreferencesForm.vue';
import PushDeviceCard from '@/components/notifications/PushDeviceCard.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import { useStorefront } from '@/composables/useStorefront';
import { privatePageSeo } from '@/lib/storefront';
import accountRoutes from '@/routes/website/account';
import type { NotificationSettingRow } from '@/types';

defineProps<{
    settings: NotificationSettingRow[];
}>();

const { t, localizeUrl } = useStorefront();

const stringKey = (row: NotificationSettingRow) => `ntf_${row.key}`;
</script>

<template>
    <SeoHead :title="t('notifications')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 md:py-12">
        <header class="space-y-2">
            <Link
                :href="localizeUrl(accountRoutes.index().url)"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                {{ t('my_account') }}
            </Link>
            <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">
                {{ t('notifications') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ t('notification_settings_intro') }}
            </p>
        </header>

        <PushDeviceCard
            :labels="{
                title: t('this_device'),
                enable: t('push_enable'),
                disable: t('push_disable'),
                enabled: t('push_on'),
                disabled: t('push_off'),
                denied: t('push_denied'),
                needsInstall: t('push_needs_install'),
                unsupported: t('push_unsupported'),
                install: t('install_app'),
                iosHint: t('install_ios_hint'),
            }"
        />

        <NotificationPreferencesForm
            :settings="settings"
            :action="localizeUrl(accountRoutes.notifications.update().url)"
            :labels="{
                type: t('notification_type'),
                push: t('channel_push'),
                email: t('channel_email'),
                alwaysOn: t('always_sent'),
                save: t('save'),
                saving: t('saving'),
            }"
            :name-for="(row) => t(stringKey(row))"
            :description-for="(row) => t(`${stringKey(row)}_desc`)"
        />
    </div>
</template>
