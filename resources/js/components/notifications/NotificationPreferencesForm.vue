<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import type { NotificationChannel, NotificationSettingRow } from '@/types';

/**
 * Per-type Push / Email choices, shared by the admin profile and the storefront account page. Labels are passed in so
 * the storefront can translate them; `nameFor` / `descriptionFor` let it translate type names too.
 */
const props = withDefaults(
    defineProps<{
        settings: NotificationSettingRow[];
        action: string;
        labels?: {
            type: string;
            push: string;
            email: string;
            alwaysOn: string;
            save: string;
            saving: string;
        };
        nameFor?: (row: NotificationSettingRow) => string;
        descriptionFor?: (row: NotificationSettingRow) => string;
    }>(),
    {
        labels: () => ({
            type: 'Notification',
            push: 'Push',
            email: 'Email',
            alwaysOn: 'Always sent',
            save: 'Save',
            saving: 'Saving…',
        }),
        nameFor: (row: NotificationSettingRow) => row.name,
        descriptionFor: (row: NotificationSettingRow) => row.description,
    },
);

const channels: NotificationChannel[] = ['push', 'mail'];

const form = useForm({
    preferences: Object.fromEntries(
        props.settings.map((row) => [
            row.key,
            Object.fromEntries(
                channels.map((channel) => [
                    channel,
                    row.channels[channel].enabled,
                ]),
            ) as Record<NotificationChannel, boolean>,
        ]),
    ) as Record<string, Record<NotificationChannel, boolean>>,
});

const channelLabel = (channel: NotificationChannel) =>
    channel === 'push' ? props.labels.push : props.labels.email;

const submit = () => {
    form.patch(props.action, { preserveScroll: true });
};
</script>

<template>
    <form class="space-y-4" @submit.prevent="submit">
        <div class="overflow-hidden rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ labels.type }}</th>
                        <th
                            v-for="channel in channels"
                            :key="channel"
                            class="w-20 px-2 py-3 text-center font-medium"
                        >
                            {{ channelLabel(channel) }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in settings"
                        :key="row.key"
                        class="border-t align-top"
                    >
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ nameFor(row) }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ descriptionFor(row) }}
                            </p>
                        </td>
                        <td
                            v-for="channel in channels"
                            :key="channel"
                            class="px-2 py-3 text-center"
                        >
                            <Checkbox
                                v-if="row.channels[channel].available"
                                :model-value="
                                    row.channels[channel].locked ||
                                    form.preferences[row.key][channel]
                                "
                                :disabled="row.channels[channel].locked"
                                :title="
                                    row.channels[channel].locked
                                        ? labels.alwaysOn
                                        : undefined
                                "
                                :aria-label="`${nameFor(row)}: ${channelLabel(channel)}`"
                                @update:model-value="
                                    (value) =>
                                        (form.preferences[row.key][channel] =
                                            value === true)
                                "
                            />
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Button type="submit" :disabled="form.processing || !form.isDirty">
            {{ form.processing ? labels.saving : labels.save }}
        </Button>
    </form>
</template>
