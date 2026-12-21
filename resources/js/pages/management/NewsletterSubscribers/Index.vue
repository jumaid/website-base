<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import NewsletterSubscriberFormModal from '@/components/management/NewsletterSubscriberFormModal.vue';
import WorkflowStatusBadge from '@/components/management/WorkflowStatusBadge.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDate, formatNumber } from '@/lib/display';
import customers from '@/routes/customers';
import newsletterSubscribers from '@/routes/newsletter-subscribers';
import type { NewsletterSubscriberRow, Paginated, SelectOption } from '@/types';

const props = defineProps<{
    subscribers: Paginated<NewsletterSubscriberRow>;
    filters: { search: string; status: string };
    status_options: SelectOption[];
    language_options: SelectOption[];
    counts: { subscribed: number; unsubscribed: number };
    permissions: {
        can_create: boolean;
        can_update: boolean;
        can_delete: boolean;
    };
}>();

const filterForm = reactive({ ...props.filters });

useAutoApplyFilters(filterForm, () => {
    router.get(newsletterSubscribers.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

const formModalOpen = ref(false);
const editing = ref<NewsletterSubscriberRow | null>(null);
const deleting = ref<NewsletterSubscriberRow | null>(null);

const openCreate = () => {
    editing.value = null;
    formModalOpen.value = true;
};

const openEdit = (subscriber: NewsletterSubscriberRow) => {
    editing.value = subscriber;
    formModalOpen.value = true;
};

const sourceLabel = (source: string | null) =>
    source ? source.replaceAll('_', ' ') : '—';

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(
        newsletterSubscribers.destroy({
            newsletterSubscriber: deleting.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleting.value = null;
            },
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Newsletter subscribers',
                href: newsletterSubscribers.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Newsletter subscribers" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Newsletter subscribers"
                description="The email marketing list: newsletter sign-ups and customers who have not opted out. Unsubscribes are always honoured."
            />
            <Button
                class="shrink-0"
                :disabled="!permissions.can_create"
                @click="openCreate"
            >
                <Plus class="size-4" />
                <span class="hidden sm:inline">Add subscriber</span>
            </Button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-md border p-3">
                <p class="text-xs text-muted-foreground">Subscribed</p>
                <p class="text-lg font-semibold">
                    {{ formatNumber(counts.subscribed) }}
                </p>
            </div>
            <div class="rounded-md border p-3">
                <p class="text-xs text-muted-foreground">Unsubscribed</p>
                <p class="text-lg font-semibold">
                    {{ formatNumber(counts.unsubscribed) }}
                </p>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Email or name"
                />
            </div>
            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All</option>
                    <option
                        v-for="option in status_options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Subscriber</th>
                        <th class="hidden px-4 py-3 md:table-cell">Customer</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Source</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Since</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="subscriber in props.subscribers.data"
                        :key="subscriber.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 align-top">
                            <p class="font-medium">{{ subscriber.email }}</p>
                            <p
                                v-if="subscriber.name"
                                class="text-xs text-muted-foreground"
                            >
                                {{ subscriber.name }}
                            </p>
                        </td>
                        <td class="hidden px-4 py-3 align-top md:table-cell">
                            <Link
                                v-if="subscriber.customer"
                                :href="
                                    customers.show({
                                        customer: subscriber.customer.id,
                                    }).url
                                "
                                class="text-primary hover:underline"
                            >
                                {{ subscriber.customer.name }}
                            </Link>
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                        <td
                            class="hidden px-4 py-3 align-top capitalize lg:table-cell"
                        >
                            {{ sourceLabel(subscriber.source) }}
                        </td>
                        <td class="hidden px-4 py-3 align-top lg:table-cell">
                            {{
                                formatDate(
                                    subscriber.status === 'subscribed'
                                        ? subscriber.subscribed_at
                                        : subscriber.unsubscribed_at,
                                )
                            }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <WorkflowStatusBadge
                                :label="subscriber.status_label"
                                :tone="subscriber.status_tone"
                            />
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    aria-label="Edit subscriber"
                                    :disabled="!permissions.can_update"
                                    @click="openEdit(subscriber)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: 'delete',
                                            label: 'Delete',
                                            icon: Trash2,
                                            destructive: true,
                                            disabled: !permissions.can_delete,
                                            onSelect: () =>
                                                (deleting = subscriber),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.subscribers.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No subscribers found for current filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="props.subscribers" />
    </div>

    <NewsletterSubscriberFormModal
        v-model:open="formModalOpen"
        :subscriber="editing"
        :status-options="status_options"
        :language-options="language_options"
    />

    <ConfirmationModal
        :open="deleting !== null"
        title="Delete subscriber"
        :description="`Remove ${deleting?.email ?? 'this address'} from the list? Customer consent records are kept. To stop marketing to someone, unsubscribe them instead.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="(open: boolean) => !open && (deleting = null)"
        @confirm="confirmDelete"
    />
</template>
