<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import Heading from '@/components/Heading.vue';
import CampaignFormModal from '@/components/management/marketing/CampaignFormModal.vue';
import WorkflowStatusBadge from '@/components/management/WorkflowStatusBadge.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatCurrency, formatDate } from '@/lib/display';
import marketingCampaigns from '@/routes/marketing-campaigns';
import type {
    CampaignFormOptions,
    CampaignRow,
    MarketingPermissions,
    Paginated,
} from '@/types';

const props = defineProps<
    {
        campaigns: Paginated<CampaignRow>;
        filters: { search: string; status: string; platform: string };
        permissions: MarketingPermissions;
    } & CampaignFormOptions
>();

const formOptions = computed<CampaignFormOptions>(() => ({
    objective_options: props.objective_options,
    status_options: props.status_options,
    platform_options: props.platform_options,
}));

const filterForm = reactive({
    ...props.filters,
    platform: (props.filters.platform === ''
        ? null
        : Number(props.filters.platform)) as number | string | null,
});

useAutoApplyFilters(filterForm, () => {
    router.get(
        marketingCampaigns.index().url,
        { ...filterForm, platform: filterForm.platform ?? '' },
        { preserveScroll: true, preserveState: true, replace: true },
    );
});

const formModalOpen = ref(false);
const editing = ref<CampaignRow | null>(null);
const deleting = ref<CampaignRow | null>(null);

const openCreate = () => {
    editing.value = null;
    formModalOpen.value = true;
};

const openEdit = (campaign: CampaignRow) => {
    editing.value = campaign;
    formModalOpen.value = true;
};

const dateRange = (campaign: CampaignRow) =>
    `${formatDate(campaign.starts_on)} – ${campaign.ends_on ? formatDate(campaign.ends_on) : 'ongoing'}`;

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(
        marketingCampaigns.destroy({ marketingCampaign: deleting.value.id })
            .url,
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
        breadcrumbs: [{ title: 'Campaigns', href: marketingCampaigns.index() }],
    },
});
</script>

<template>
    <Head title="Campaigns" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Marketing campaigns"
                description="Where and when you promote, what it costs and what it brought in."
            />
            <Button
                class="shrink-0"
                :disabled="!permissions.can_create"
                @click="openCreate"
            >
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create campaign</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Name or reference"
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
            <div class="grid gap-2">
                <Label>Platform</Label>
                <LiveSearchSelect
                    v-model="filterForm.platform"
                    :options="platform_options"
                    placeholder="All platforms"
                    clearable
                />
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Campaign</th>
                        <th class="hidden px-4 py-3 md:table-cell">
                            Platforms
                        </th>
                        <th class="hidden px-4 py-3 lg:table-cell">Dates</th>
                        <th class="hidden px-4 py-3 text-right lg:table-cell">
                            Budget
                        </th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="campaign in props.campaigns.data"
                        :key="campaign.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 align-top">
                            <Link
                                :href="
                                    marketingCampaigns.show({
                                        marketingCampaign: campaign.id,
                                    }).url
                                "
                                class="font-medium text-primary hover:underline"
                            >
                                {{ campaign.name }}
                            </Link>
                            <p class="text-xs text-muted-foreground">
                                {{ campaign.reference }} ·
                                {{ campaign.objective_label }}
                            </p>
                        </td>
                        <td class="hidden px-4 py-3 align-top md:table-cell">
                            {{ campaign.platform_names.join(', ') || '—' }}
                        </td>
                        <td class="hidden px-4 py-3 align-top lg:table-cell">
                            {{ dateRange(campaign) }}
                        </td>
                        <td
                            class="hidden px-4 py-3 text-right align-top lg:table-cell"
                        >
                            {{
                                campaign.budget_amount
                                    ? formatCurrency(
                                          campaign.budget_amount,
                                          'MVR',
                                      )
                                    : '—'
                            }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <WorkflowStatusBadge
                                :label="campaign.status_label"
                                :tone="campaign.status_tone"
                            />
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    aria-label="Edit campaign"
                                    :disabled="!permissions.can_update"
                                    @click="openEdit(campaign)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: 'view',
                                            label: 'View details',
                                            icon: Eye,
                                            href: marketingCampaigns.show({
                                                marketingCampaign: campaign.id,
                                            }),
                                        },
                                        {
                                            key: 'delete',
                                            label: 'Delete',
                                            icon: Trash2,
                                            destructive: true,
                                            disabled: !permissions.can_delete,
                                            onSelect: () =>
                                                (deleting = campaign),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.campaigns.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No campaigns found for current filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="props.campaigns" />
    </div>

    <CampaignFormModal
        v-model:open="formModalOpen"
        :campaign="editing"
        :options="formOptions"
    />

    <ConfirmationModal
        :open="deleting !== null"
        title="Delete campaign"
        :description="`Delete ${deleting?.name ?? 'this campaign'}? Its expenses stay in Finance and the messages it sent stay in the log.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="(open: boolean) => !open && (deleting = null)"
        @confirm="confirmDelete"
    />
</template>
