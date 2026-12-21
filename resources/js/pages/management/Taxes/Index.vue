<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import TaxCodeFormModal from '@/components/management/TaxCodeFormModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatNumber } from '@/lib/display';
import taxRoutes from '@/routes/taxes';

type TaxCodeRow = {
    id: number;
    code: string;
    name: string;
    sector: 'general' | 'tourism' | 'exempt';
    rate: string;
    effective_from: string;
    effective_to: string | null;
    is_inclusive: boolean;
    is_active: boolean;
    reference: string | null;
};

const props = defineProps<{
    taxCodes: TaxCodeRow[];
    filters: {
        search: string;
        sector: string;
        status: string;
    };
}>();

const filterForm = reactive({
    search: props.filters.search ?? '',
    sector: props.filters.sector ?? '',
    status: props.filters.status ?? '',
});

const applyFilters = () => {
    router.get(
        taxRoutes.index().url,
        {
            search: filterForm.search,
            sector: filterForm.sector,
            status: filterForm.status,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
};

useAutoApplyFilters(filterForm, applyFilters);

const createModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const editingTaxCode = ref<TaxCodeRow | null>(null);
const deletingTaxCode = ref<TaxCodeRow | null>(null);

const openCreateModal = () => {
    createModalOpen.value = true;
};

const openEditModal = (taxCode: TaxCodeRow) => {
    editingTaxCode.value = taxCode;
    editModalOpen.value = true;
};

const openDeleteModal = (taxCode: TaxCodeRow) => {
    deletingTaxCode.value = taxCode;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deletingTaxCode.value) {
        return;
    }

    router.delete(
        taxRoutes.destroy({ taxCode: deletingTaxCode.value.id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteModalOpen.value = false;
                deletingTaxCode.value = null;
            },
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Taxes',
                href: taxRoutes.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Taxes" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Tax codes"
                description="Create and maintain date-effective tax rates for GST reporting."
            />

            <Button class="shrink-0" @click="openCreateModal">
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create tax code</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Code, name, or reference"
                />
            </div>

            <div class="grid gap-2">
                <Label for="sector">Sector</Label>
                <select
                    id="sector"
                    v-model="filterForm.sector"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All sectors</option>
                    <option value="general">General</option>
                    <option value="tourism">Tourism</option>
                    <option value="exempt">Exempt</option>
                </select>
            </div>

            <div class="grid gap-2 md:max-w-sm">
                <Label for="status">Status</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="hidden px-4 py-3 md:table-cell">Rate</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Sector</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="taxCode in taxCodes"
                        :key="taxCode.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 font-medium">
                            <Link
                                :href="taxRoutes.show({ taxCode: taxCode.id })"
                                class="text-primary hover:underline"
                            >
                                {{ taxCode.code }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">{{ taxCode.name }}</td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{ formatNumber(taxCode.rate, 2) }}%
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ taxCode.sector }}
                        </td>
                        <td class="px-4 py-3">
                            {{ taxCode.is_active ? 'Active' : 'Inactive' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `view-${taxCode.id}`,
                                            label: 'View tax code',
                                            icon: Eye,
                                            href: taxRoutes.show({
                                                taxCode: taxCode.id,
                                            }),
                                        },
                                        {
                                            key: `edit-${taxCode.id}`,
                                            label: 'Edit tax code',
                                            icon: Pencil,
                                            onSelect: () =>
                                                openEditModal(taxCode),
                                        },
                                        {
                                            key: `delete-${taxCode.id}`,
                                            label: 'Delete tax code',
                                            icon: Trash2,
                                            onSelect: () =>
                                                openDeleteModal(taxCode),
                                            destructive: true,
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="taxCodes.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No tax codes found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <TaxCodeFormModal
        :open="createModalOpen"
        @update:open="createModalOpen = $event"
    />

    <TaxCodeFormModal
        :open="editModalOpen"
        :tax-code="editingTaxCode"
        @update:open="
            editModalOpen = $event;
            if (!$event) editingTaxCode = null;
        "
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete tax code?"
        :description="`This will permanently delete ${deletingTaxCode?.code ?? 'this tax code'}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
