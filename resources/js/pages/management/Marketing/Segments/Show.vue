<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Send, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import CustomerSegmentFormModal from '@/components/management/marketing/CustomerSegmentFormModal.vue';
import MarketingMessageFormModal from '@/components/management/marketing/MarketingMessageFormModal.vue';
import MarketingMessagesTable from '@/components/management/marketing/MarketingMessagesTable.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/display';
import customerSegments from '@/routes/customer-segments';
import customers from '@/routes/customers';
import type {
    CustomerSegmentRow,
    MarketingMessageRow,
    MarketingPermissions,
    MessageFormOptions,
    Paginated,
    SegmentMemberRow,
} from '@/types';

const props = defineProps<
    {
        segment: CustomerSegmentRow & {
            reachable_count: number;
            messages: MarketingMessageRow[];
        };
        members: Paginated<SegmentMemberRow>;
        permissions: MarketingPermissions;
    } & MessageFormOptions
>();

const messageOptions = computed<MessageFormOptions>(() => ({
    audience_options: props.audience_options,
    campaign_options: props.campaign_options,
}));

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const messageModalOpen = ref(false);

const showActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit rules',
        icon: Pencil,
        disabled: !props.permissions.can_update,
        onSelect: () => {
            editModalOpen.value = true;
        },
    },
    {
        key: 'send',
        label: 'Send message',
        icon: Send,
        disabled: !props.permissions.can_send,
        onSelect: () => {
            messageModalOpen.value = true;
        },
    },
    {
        key: 'delete',
        label: 'Delete',
        icon: Trash2,
        destructive: true,
        disabled: !props.permissions.can_delete,
        onSelect: () => {
            deleteModalOpen.value = true;
        },
    },
]);

const confirmDelete = () => {
    router.delete(
        customerSegments.destroy({ customerSegment: props.segment.id }).url,
        {
            onSuccess: () => {
                deleteModalOpen.value = false;
            },
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Customer Segments', href: customerSegments.index() },
            { title: 'Segment Details', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="segment.name" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            :title="segment.name"
            :description="segment.description ?? undefined"
            :back-href="customerSegments.index()"
            :actions="showActions"
        />

        <section class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-md border p-4 sm:col-span-1">
                <p class="text-sm text-muted-foreground">Customers</p>
                <p class="mt-1 text-xl font-semibold">
                    {{ formatNumber(members.total) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ formatNumber(segment.reachable_count) }} can receive
                    marketing
                </p>
            </div>
            <div class="rounded-md border p-4 sm:col-span-2">
                <p class="text-sm text-muted-foreground">Rules</p>
                <ul class="mt-2 flex flex-wrap gap-1">
                    <li v-for="rule in segment.rules_summary" :key="rule">
                        <Badge variant="secondary">{{ rule }}</Badge>
                    </li>
                </ul>
            </div>
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <Heading
                title="Customers in this segment"
                variant="small"
                description="Worked out live from the rules above."
            />
            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2">Customer</th>
                            <th class="hidden px-3 py-2 md:table-cell">
                                Email
                            </th>
                            <th class="hidden px-3 py-2 lg:table-cell">
                                Country
                            </th>
                            <th class="hidden px-3 py-2 md:table-cell">
                                Marketing
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="member in members.data"
                            :key="member.id"
                            class="border-t"
                        >
                            <td class="px-3 py-2">
                                <Link
                                    :href="
                                        customers.show({ customer: member.id })
                                            .url
                                    "
                                    class="text-primary hover:underline"
                                >
                                    {{ member.name }}
                                </Link>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        member.type === 'business'
                                            ? 'Business'
                                            : 'Individual'
                                    }}
                                    ·
                                    {{
                                        member.has_account
                                            ? 'Website account'
                                            : 'No account'
                                    }}
                                </p>
                            </td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                {{ member.email ?? '—' }}
                            </td>
                            <td class="hidden px-3 py-2 lg:table-cell">
                                {{ member.country ?? '—' }}
                            </td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                <Badge
                                    :variant="
                                        member.allows_marketing
                                            ? 'default'
                                            : 'outline'
                                    "
                                >
                                    {{
                                        member.allows_marketing
                                            ? 'Allowed'
                                            : 'Opted out'
                                    }}
                                </Badge>
                            </td>
                        </tr>
                        <tr v-if="members.data.length === 0">
                            <td
                                colspan="4"
                                class="px-3 py-6 text-center text-muted-foreground"
                            >
                                No customers match these rules.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <TablePagination :pagination="members" />
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    title="Messages"
                    variant="small"
                    description="Sent to this segment (latest 20)."
                />
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!permissions.can_send"
                    @click="messageModalOpen = true"
                >
                    <Send class="size-4" />
                    Send message
                </Button>
            </div>
            <MarketingMessagesTable
                :messages="segment.messages"
                show-campaign
            />
        </section>
    </div>

    <CustomerSegmentFormModal v-model:open="editModalOpen" :segment="segment" />

    <MarketingMessageFormModal
        v-model:open="messageModalOpen"
        :options="messageOptions"
        :segment-id="segment.id"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete segment"
        :description="`Delete ${segment.name}? Customers are not affected, and messages already sent keep their audience name.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
