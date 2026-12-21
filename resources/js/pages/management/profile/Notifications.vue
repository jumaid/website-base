<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import NotificationPreferencesForm from '@/components/notifications/NotificationPreferencesForm.vue';
import PushDeviceCard from '@/components/notifications/PushDeviceCard.vue';
import { formatDateTime } from '@/lib/display';
import notificationSettings from '@/routes/notification-settings';
import type { NotificationSettingRow } from '@/types';

defineProps<{
    settings: NotificationSettingRow[];
    devices: Array<{
        id: number;
        endpoint: string;
        service: string;
        created_at: string | null;
    }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Notification settings',
                href: notificationSettings.edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Notification settings" />

    <h1 class="sr-only">Notification settings</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Notification settings"
            description="Every notification appears in the bell. Choose which ones also reach you by push and by email."
        />

        <PushDeviceCard />

        <NotificationPreferencesForm
            :settings="settings"
            :action="notificationSettings.update().url"
        />

        <div v-if="devices.length > 0" class="space-y-2">
            <Heading
                variant="small"
                title="Devices receiving push"
                description="Browsers and installed apps signed in to your account with push turned on."
            />
            <ul class="divide-y rounded-md border text-sm">
                <li
                    v-for="device in devices"
                    :key="device.id"
                    class="flex items-center justify-between gap-3 px-4 py-2"
                >
                    <span class="truncate">{{ device.service }}</span>
                    <span class="shrink-0 text-xs text-muted-foreground">
                        Added {{ formatDateTime(device.created_at) }}
                    </span>
                </li>
            </ul>
        </div>
    </div>
</template>
