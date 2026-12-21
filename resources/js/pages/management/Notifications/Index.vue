<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, CheckCheck, ExternalLink, Settings, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import notificationSettings from '@/routes/notification-settings';
import notificationRoutes from '@/routes/notifications';
import type { NotificationItem } from '@/types';

const props = defineProps<{
    notifications: {
        data: NotificationItem[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { status: 'all' | 'unread'; type: string };
    types: Array<{ value: string; label: string }>;
}>();

const filterForm = reactive({
    status: props.filters.status,
    type: props.filters.type ?? '',
});

useAutoApplyFilters(filterForm, () => {
    router.get(notificationRoutes.index().url, filterForm, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const deleting = ref<NotificationItem | null>(null);
const deleteOpen = ref(false);
const processing = ref(false);

const open = (item: NotificationItem) =>
    router.post(notificationRoutes.open(item.id).url);

const markRead = (item: NotificationItem) =>
    router.patch(
        notificationRoutes.read(item.id).url,
        {},
        { preserveScroll: true },
    );

const markAllRead = () =>
    router.patch(
        notificationRoutes.readAll().url,
        {},
        { preserveScroll: true },
    );

const confirmDelete = (item: NotificationItem) => {
    deleting.value = item;
    deleteOpen.value = true;
};

const destroy = () => {
    if (!deleting.value) {
        return;
    }

    processing.value = true;
    router.delete(notificationRoutes.destroy(deleting.value.id).url, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            deleteOpen.value = false;
            deleting.value = null;
        },
    });
};

const actionsFor = (item: NotificationItem) => [
    ...(item.url
        ? [
              {
                  key: `open-${item.id}`,
                  label: 'Open',
                  icon: ExternalLink,
                  onSelect: () => open(item),
              },
          ]
        : []),
    ...(item.read_at
        ? []
        : [
              {
                  key: `read-${item.id}`,
                  label: 'Mark as read',
                  icon: Check,
                  onSelect: () => markRead(item),
              },
          ]),
    {
        key: `delete-${item.id}`,
        label: 'Delete notification',
        icon: Trash2,
        destructive: true,
        onSelect: () => confirmDelete(item),
    },
];

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Notifications', href: notificationRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Notifications" />

    <div class="space-y-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                title="Notifications"
                description="Everything the system has told you about. Choose what also reaches you by push or email in your settings."
            />
            <div class="flex gap-2">
                <Button variant="outline" size="sm" as-child>
                    <Link :href="notificationSettings.edit()">
                        <Settings class="size-4" />
                        Settings
                    </Link>
                </Button>
                <Button size="sm" @click="markAllRead">
                    <CheckCheck class="size-4" />
                    Mark all read
                </Button>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2">
                <Label for="status">Show</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="all">All</option>
                    <option value="unread">Unread only</option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="type">Type</Label>
                <select
                    id="type"
                    v-model="filterForm.type"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All types</option>
                    <option
                        v-for="type in types"
                        :key="type.value"
                        :value="type.value"
                    >
                        {{ type.label }}
                    </option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Notification</th>
                        <th class="hidden px-4 py-3 md:table-cell">Type</th>
                        <th class="hidden px-4 py-3 sm:table-cell">Received</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="item in notifications.data"
                        :key="item.id"
                        class="border-t align-top"
                        :class="{ 'bg-muted/30': !item.read_at }"
                    >
                        <td class="px-4 py-3">
                            <button
                                type="button"
                                class="text-left hover:underline"
                                :class="{ 'font-semibold': !item.read_at }"
                                @click="open(item)"
                            >
                                {{ item.title }}
                            </button>
                            <p class="text-xs text-muted-foreground">
                                {{ item.body }}
                            </p>
                            <p class="text-xs text-muted-foreground sm:hidden">
                                {{ formatDateTime(item.created_at) }}
                            </p>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <Badge variant="outline">{{
                                item.type_name
                            }}</Badge>
                        </td>
                        <td
                            class="hidden px-4 py-3 whitespace-nowrap sm:table-cell"
                        >
                            {{ formatDateTime(item.created_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown :items="actionsFor(item)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="notifications.data.length === 0">
                        <td
                            colspan="4"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No notifications.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="notifications" />
    </div>

    <ConfirmationModal
        v-model:open="deleteOpen"
        title="Delete notification"
        description="This removes the notification from your list. It cannot be undone."
        confirm-label="Delete"
        variant="destructive"
        :processing="processing"
        @confirm="destroy"
    />
</template>
