<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { BarChart3, Pencil, Plus, Send, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import CampaignFormModal from '@/components/management/marketing/CampaignFormModal.vue';
import CampaignMetricFormModal from '@/components/management/marketing/CampaignMetricFormModal.vue';
import MarketingMessageFormModal from '@/components/management/marketing/MarketingMessageFormModal.vue';
import MarketingMessagesTable from '@/components/management/marketing/MarketingMessagesTable.vue';
import WorkflowStatusBadge from '@/components/management/WorkflowStatusBadge.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatNumber } from '@/lib/display';
import marketingCampaigns from '@/routes/marketing-campaigns';
import type {
    CampaignDetail,
    CampaignFormOptions,
    CampaignMetricRow,
    CampaignPerformance,
    MarketingPermissions,
    MessageFormOptions,
} from '@/types';

const props = defineProps<
    {
        campaign: CampaignDetail;
        performance: CampaignPerformance;
        permissions: MarketingPermissions;
    } & CampaignFormOptions &
        MessageFormOptions
>();

const formOptions = computed<CampaignFormOptions>(() => ({
    objective_options: props.objective_options,
    status_options: props.status_options,
    platform_options: props.platform_options,
}));

const messageOptions = computed<MessageFormOptions>(() => ({
    audience_options: props.audience_options,
    campaign_options: props.campaign_options,
}));

const campaignKey = computed(() => ({
    marketingCampaign: props.campaign.id,
}));

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const messageModalOpen = ref(false);
const metricModalOpen = ref(false);
const editingMetric = ref<CampaignMetricRow | null>(null);
const deletingMetric = ref<CampaignMetricRow | null>(null);

const openMetric = (metric: CampaignMetricRow | null) => {
    editingMetric.value = metric;
    metricModalOpen.value = true;
};

const showActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit',
        icon: Pencil,
        disabled: !props.permissions.can_update,
        onSelect: () => {
            editModalOpen.value = true;
        },
    },
    {
        key: 'results',
        label: 'Record results',
        icon: BarChart3,
        disabled: !props.permissions.can_update,
        onSelect: () => openMetric(null),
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

const confirmDeleteMetric = () => {
    if (!deletingMetric.value) {
        return;
    }

    router.delete(
        marketingCampaigns.metrics.destroy({
            ...campaignKey.value,
            campaignMetric: deletingMetric.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deletingMetric.value = null;
            },
        },
    );
};

const confirmDelete = () => {
    router.delete(marketingCampaigns.destroy(campaignKey.value).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

const money = (value: string | null) =>
    value === null ? '—' : formatCurrency(value, 'MVR');

const summaryCards = computed(() => [
    {
        label: 'Budget',
        value: money(props.performance.budget),
        hint: props.performance.budget ? null : 'No budget set',
    },
    {
        label: 'Reported results',
        value: `${formatNumber(props.performance.reach)} reach`,
        hint: `${formatNumber(props.performance.impressions)} impressions · ${formatNumber(props.performance.clicks)} clicks · ${formatNumber(props.performance.engagements)} engagements`,
    },
    {
        label: 'Reported sales',
        value: money(props.performance.reported_revenue),
        hint: `${formatNumber(props.performance.reported_orders)} sales entered by hand`,
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Campaigns', href: marketingCampaigns.index() },
            { title: 'Campaign Details', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="campaign.name" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            :title="campaign.name"
            :description="`${campaign.reference} · ${campaign.objective_label}`"
            :back-href="marketingCampaigns.index()"
            :actions="showActions"
        />

        <section class="rounded-md border p-4">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <WorkflowStatusBadge
                            :label="campaign.status_label"
                            :tone="campaign.status_tone"
                        />
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Dates</dt>
                    <dd class="mt-1">
                        {{ formatDate(campaign.starts_on) }} –
                        {{
                            campaign.ends_on
                                ? formatDate(campaign.ends_on)
                                : 'ongoing'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Platforms</dt>
                    <dd class="mt-1 flex flex-wrap gap-1">
                        <Badge
                            v-for="name in campaign.platform_names"
                            :key="name"
                            variant="secondary"
                        >
                            {{ name }}
                        </Badge>
                        <span v-if="campaign.platform_names.length === 0"
                            >—</span
                        >
                    </dd>
                </div>
                <div v-if="campaign.creator_name">
                    <dt class="text-muted-foreground">Created by</dt>
                    <dd class="mt-1">{{ campaign.creator_name }}</dd>
                </div>
                <div v-if="campaign.notes" class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-muted-foreground">Notes</dt>
                    <dd class="mt-1 whitespace-pre-wrap">
                        {{ campaign.notes }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="card in summaryCards"
                :key="card.label"
                class="rounded-md border p-4"
            >
                <p class="text-sm text-muted-foreground">{{ card.label }}</p>
                <p class="mt-1 text-xl font-semibold">{{ card.value }}</p>
                <p v-if="card.hint" class="mt-1 text-xs text-muted-foreground">
                    {{ card.hint }}
                </p>
            </div>
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    title="Results"
                    variant="small"
                    description="Figures copied from each platform's insights."
                />
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!permissions.can_update"
                    @click="openMetric(null)"
                >
                    <Plus class="size-4" />
                    Record results
                </Button>
            </div>
            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2">Date</th>
                            <th class="px-3 py-2">Platform</th>
                            <th
                                class="hidden px-3 py-2 text-right md:table-cell"
                            >
                                Reach
                            </th>
                            <th
                                class="hidden px-3 py-2 text-right lg:table-cell"
                            >
                                Impressions
                            </th>
                            <th
                                class="hidden px-3 py-2 text-right lg:table-cell"
                            >
                                Clicks
                            </th>
                            <th
                                class="hidden px-3 py-2 text-right md:table-cell"
                            >
                                Orders
                            </th>
                            <th class="px-3 py-2 text-right">Revenue</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="metric in campaign.metrics"
                            :key="metric.id"
                            class="border-t"
                        >
                            <td class="px-3 py-2">
                                {{ formatDate(metric.recorded_on) }}
                            </td>
                            <td class="px-3 py-2">
                                {{ metric.platform_name ?? 'All' }}
                            </td>
                            <td
                                class="hidden px-3 py-2 text-right md:table-cell"
                            >
                                {{ formatNumber(metric.reach) }}
                            </td>
                            <td
                                class="hidden px-3 py-2 text-right lg:table-cell"
                            >
                                {{ formatNumber(metric.impressions) }}
                            </td>
                            <td
                                class="hidden px-3 py-2 text-right lg:table-cell"
                            >
                                {{ formatNumber(metric.clicks) }}
                            </td>
                            <td
                                class="hidden px-3 py-2 text-right md:table-cell"
                            >
                                {{ formatNumber(metric.orders) }}
                            </td>
                            <td class="px-3 py-2 text-right">
                                {{ money(metric.revenue) }}
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-8 min-w-8 px-2"
                                        aria-label="Edit results"
                                        :disabled="!permissions.can_update"
                                        @click="openMetric(metric)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-8 min-w-8 px-2"
                                        aria-label="Delete results"
                                        :disabled="!permissions.can_update"
                                        @click="deletingMetric = metric"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="campaign.metrics.length === 0">
                            <td
                                colspan="8"
                                class="px-3 py-6 text-center text-muted-foreground"
                            >
                                No results recorded yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    title="Messages"
                    variant="small"
                    description="Emails and push notifications sent for this campaign (latest 20)."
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
            <MarketingMessagesTable :messages="campaign.messages" />
        </section>
    </div>

    <CampaignFormModal
        v-model:open="editModalOpen"
        :campaign="campaign"
        :options="formOptions"
    />

    <CampaignMetricFormModal
        v-model:open="metricModalOpen"
        :campaign-id="campaign.id"
        :metric="editingMetric"
        :platform-options="platform_options"
    />

    <MarketingMessageFormModal
        v-model:open="messageModalOpen"
        :options="messageOptions"
        :campaign-id="campaign.id"
    />

    <ConfirmationModal
        :open="deletingMetric !== null"
        title="Delete results"
        :description="`Delete the results recorded on ${formatDate(deletingMetric?.recorded_on ?? null)}?`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="(open: boolean) => !open && (deletingMetric = null)"
        @confirm="confirmDeleteMetric"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete campaign"
        :description="`Delete ${campaign.name}? The messages it sent stay in the log.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
