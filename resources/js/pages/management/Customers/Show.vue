<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import CustomerAddressFormModal from '@/components/management/CustomerAddressFormModal.vue';
import CustomerFormModal from '@/components/management/CustomerFormModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/display';
import customerRoutes from '@/routes/customers';

const props = defineProps<{
    customer: {
        id: number;
        type: 'individual' | 'business';
        name: string;
        email: string | null;
        phone: string | null;
        country: string | null;
        notes: string | null;
        consent_at: string | null;
        created_at: string | null;
        updated_at: string | null;
        addresses: Array<{
            id: number;
            label: string | null;
            recipient_name: string | null;
            phone: string | null;
            country: string | null;
            state: string | null;
            city: string | null;
            address_line_1: string;
            address_line_2: string | null;
            postal_code: string | null;
            is_default_billing: boolean;
            is_default_shipping: boolean;
        }>;
        consents: Array<{
            id: number;
            consent_type: string;
            consent_given: boolean;
            consented_at: string | null;
            expires_at: string | null;
            source: string | null;
            notes: string | null;
        }>;
        customer_notes: Array<{
            id: number;
            note: string;
            noted_at: string | null;
            author_name: string | null;
        }>;
    };
}>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const addressModalOpen = ref(false);
const editAddressModalOpen = ref(false);
const deleteAddressModalOpen = ref(false);

type AddressRow = (typeof props.customer.addresses)[number];
const editingAddress = ref<AddressRow | null>(null);
const deletingAddress = ref<AddressRow | null>(null);

const openEditAddress = (address: AddressRow) => {
    editingAddress.value = address;
    editAddressModalOpen.value = true;
};

const openDeleteAddress = (address: AddressRow) => {
    deletingAddress.value = address;
    deleteAddressModalOpen.value = true;
};

const confirmDeleteAddress = () => {
    if (!deletingAddress.value) return;
    useForm({}).delete(
        customerRoutes.addresses.destroy({
            customer: props.customer.id,
            address: deletingAddress.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteAddressModalOpen.value = false;
                deletingAddress.value = null;
            },
        },
    );
};

const confirmDelete = () => {
    useForm({}).delete(
        customerRoutes.destroy({ customer: props.customer.id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteModalOpen.value = false;
            },
        },
    );
};

const pageActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit customer',
        icon: Pencil,
        onSelect: () => {
            editModalOpen.value = true;
        },
    },
    {
        key: 'delete',
        label: 'Delete customer',
        icon: Trash2,
        destructive: true,
        onSelect: () => {
            deleteModalOpen.value = true;
        },
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Customers', href: customerRoutes.index() },
            { title: 'Details', href: customerRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Customer details" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="Customer details"
            description="Customer profile, addresses, consent history and notes."
            :back-href="customerRoutes.index()"
            :actions="pageActions"
        />

        <div class="rounded-md border bg-muted/30">
            <dl class="grid gap-0 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Name</dt>
                    <dd class="font-medium">{{ customer.name }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Type</dt>
                    <dd class="font-medium">
                        {{
                            customer.type === 'business'
                                ? 'Business'
                                : 'Individual'
                        }}
                    </dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Email</dt>
                    <dd class="font-medium">{{ customer.email ?? '—' }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Phone</dt>
                    <dd class="font-medium">{{ customer.phone ?? '—' }}</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Country</dt>
                    <dd class="font-medium">{{ customer.country ?? '—' }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">
                        Consent captured
                    </dt>
                    <dd class="font-medium">
                        {{ formatDateTime(customer.consent_at) }}
                    </dd>
                </div>
                <div class="border-b p-4 sm:col-span-2">
                    <dt class="text-xs text-muted-foreground">Notes</dt>
                    <dd class="font-medium">{{ customer.notes ?? '—' }}</dd>
                </div>
                <div class="p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Created at</dt>
                    <dd class="font-medium">
                        {{ formatDateTime(customer.created_at) }}
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-muted-foreground">Updated at</dt>
                    <dd class="font-medium">
                        {{ formatDateTime(customer.updated_at) }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-sm font-semibold">Addresses</h2>
                <Button
                    type="button"
                    variant="outline"
                    @click="addressModalOpen = true"
                >
                    <Plus class="size-4" />
                    <span>Add address</span>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-4 py-3">Address</th>
                            <th class="hidden px-4 py-3 md:table-cell">
                                Recipient
                            </th>
                            <th class="px-4 py-3">Defaults</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="address in customer.addresses"
                            :key="address.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3">
                                <div class="font-medium">
                                    {{ address.label ?? 'Address' }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ address.address_line_1 }}
                                    <template v-if="address.address_line_2">
                                        , {{ address.address_line_2 }}
                                    </template>
                                    <template v-if="address.city"
                                        >, {{ address.city }}</template
                                    >
                                    <template v-if="address.state"
                                        >, {{ address.state }}</template
                                    >
                                    <template v-if="address.country"
                                        >, {{ address.country }}</template
                                    >
                                </div>
                            </td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                <div>{{ address.recipient_name ?? '—' }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ address.phone ?? '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs">
                                    <span v-if="address.is_default_billing"
                                        >Billing</span
                                    >
                                    <span
                                        v-if="
                                            address.is_default_billing &&
                                            address.is_default_shipping
                                        "
                                    >
                                        ·
                                    </span>
                                    <span v-if="address.is_default_shipping"
                                        >Shipping</span
                                    >
                                    <span
                                        v-if="
                                            !address.is_default_billing &&
                                            !address.is_default_shipping
                                        "
                                    >
                                        —
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    <RowActionsDropdown
                                        :items="[
                                            {
                                                key: `edit-address-${address.id}`,
                                                label: 'Edit address',
                                                icon: Pencil,
                                                onSelect: () =>
                                                    openEditAddress(address),
                                            },
                                            {
                                                key: `delete-address-${address.id}`,
                                                label: 'Delete address',
                                                icon: Trash2,
                                                destructive: true,
                                                onSelect: () =>
                                                    openDeleteAddress(address),
                                            },
                                        ]"
                                    />
                                </div>
                            </td>
                        </tr>

                        <tr v-if="customer.addresses.length === 0">
                            <td
                                class="px-4 py-8 text-center text-muted-foreground"
                                colspan="4"
                            >
                                No addresses found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-3">
            <h2 class="text-sm font-semibold">Consent history</h2>

            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-4 py-3">Type</th>
                            <th class="hidden px-4 py-3 md:table-cell">
                                Source
                            </th>
                            <th class="px-4 py-3">Captured</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="consent in customer.consents"
                            :key="consent.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3 font-medium">
                                {{ consent.consent_type }}
                            </td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                {{ consent.source ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ formatDateTime(consent.consented_at) }}
                            </td>
                            <td class="px-4 py-3">
                                {{
                                    consent.consent_given ? 'Given' : 'Revoked'
                                }}
                            </td>
                        </tr>

                        <tr v-if="customer.consents.length === 0">
                            <td
                                class="px-4 py-8 text-center text-muted-foreground"
                                colspan="4"
                            >
                                No consent records found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-3">
            <h2 class="text-sm font-semibold">CRM notes</h2>

            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-4 py-3">Note</th>
                            <th class="hidden px-4 py-3 md:table-cell">By</th>
                            <th class="px-4 py-3">At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="customerNote in customer.customer_notes"
                            :key="customerNote.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3">{{ customerNote.note }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                {{ customerNote.author_name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ formatDateTime(customerNote.noted_at) }}
                            </td>
                        </tr>

                        <tr v-if="customer.customer_notes.length === 0">
                            <td
                                class="px-4 py-8 text-center text-muted-foreground"
                                colspan="3"
                            >
                                No notes found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <CustomerFormModal
        v-model:open="editModalOpen"
        :customer="{
            id: customer.id,
            type: customer.type,
            name: customer.name,
            email: customer.email,
            phone: customer.phone,
            country: customer.country,
            notes: customer.notes,
            consent_at: customer.consent_at,
        }"
        :redirect-to="customerRoutes.show({ customer: customer.id }).url"
    />

    <CustomerAddressFormModal
        v-model:open="addressModalOpen"
        :customer-id="customer.id"
    />

    <CustomerAddressFormModal
        v-if="editingAddress"
        v-model:open="editAddressModalOpen"
        :customer-id="customer.id"
        :address="editingAddress"
    />

    <ConfirmationModal
        v-model:open="deleteAddressModalOpen"
        title="Delete address?"
        description="This will permanently delete this address."
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDeleteAddress"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete customer?"
        :description="`This will permanently delete ${customer.name}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
