<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import CustomerFormModal from '@/components/management/CustomerFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import customerRoutes from '@/routes/customers';

type CustomerRow = {
    id: number;
    type: 'individual' | 'business';
    name: string;
    email: string | null;
    phone: string | null;
    country: string | null;
    notes: string | null;
    consent_at: string | null;
    created_at: string | null;
};

interface PaginatedCustomers {
    data: CustomerRow[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    customers: PaginatedCustomers;
    filters: {
        search: string;
        type: string;
    };
}>();

const createModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const editingCustomer = ref<CustomerRow | null>(null);
const deletingCustomer = ref<CustomerRow | null>(null);

const openCreateModal = () => {
    editingCustomer.value = null;
    createModalOpen.value = true;
};

const openEditModal = (customer: CustomerRow) => {
    editingCustomer.value = customer;
    editModalOpen.value = true;
};

const openDeleteModal = (customer: CustomerRow) => {
    deletingCustomer.value = customer;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deletingCustomer.value) {
        return;
    }

    router.delete(
        customerRoutes.destroy({ customer: deletingCustomer.value.id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteModalOpen.value = false;
                deletingCustomer.value = null;
            },
        },
    );
};

const filterForm = reactive({
    search: props.filters.search ?? '',
    type: props.filters.type ?? '',
});

const applyFilters = () => {
    router.get(
        customerRoutes.index().url,
        {
            search: filterForm.search,
            type: filterForm.type,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
};

useAutoApplyFilters(filterForm, applyFilters);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Customers',
                href: customerRoutes.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Customers" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Customers"
                description="Track customer profiles and view CRM details."
            />

            <Button class="shrink-0" @click="openCreateModal">
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create customer</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Name, email, or phone"
                />
            </div>

            <div class="grid gap-2">
                <Label for="type">Type</Label>
                <select
                    id="type"
                    v-model="filterForm.type"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All types</option>
                    <option value="individual">Individual</option>
                    <option value="business">Business</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Customer</th>
                        <th class="hidden px-4 py-3 md:table-cell">Contact</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Consent</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="customer in customers.data"
                        :key="customer.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3">
                            <div class="font-medium">
                                <Link
                                    :href="
                                        customerRoutes.show({
                                            customer: customer.id,
                                        })
                                    "
                                    class="text-primary hover:underline"
                                >
                                    {{ customer.name }}
                                </Link>
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ customer.country ?? '—' }}
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <div>{{ customer.email ?? '—' }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ customer.phone ?? '—' }}
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ formatDateTime(customer.consent_at) }}
                        </td>
                        <td class="px-4 py-3">
                            {{
                                customer.type === 'business'
                                    ? 'Business'
                                    : 'Individual'
                            }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `view-${customer.id}`,
                                            label: 'View customer',
                                            icon: Eye,
                                            href: customerRoutes.show({
                                                customer: customer.id,
                                            }),
                                        },
                                        {
                                            key: `edit-${customer.id}`,
                                            label: 'Edit customer',
                                            icon: Pencil,
                                            onSelect: () =>
                                                openEditModal(customer),
                                        },
                                        {
                                            key: `delete-${customer.id}`,
                                            label: 'Delete customer',
                                            icon: Trash2,
                                            destructive: true,
                                            onSelect: () =>
                                                openDeleteModal(customer),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>

                    <tr v-if="customers.data.length === 0">
                        <td
                            class="px-4 py-8 text-center text-muted-foreground"
                            colspan="5"
                        >
                            No customers found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="customers" />
    </div>

    <CustomerFormModal v-model:open="createModalOpen" />

    <CustomerFormModal
        v-if="editingCustomer"
        v-model:open="editModalOpen"
        :customer="editingCustomer"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete customer?"
        :description="`This will permanently delete ${deletingCustomer?.name ?? 'this customer'}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
