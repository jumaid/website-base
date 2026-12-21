<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import CurrencyFormModal from '@/components/management/CurrencyFormModal.vue';
import currencyRoutes from '@/routes/currencies';
import { Pencil, Trash2 } from '@lucide/vue';

const props = defineProps<{
    currency: {
        id: number;
        code: string;
        name: string;
        symbol: string | null;
        decimal_places: number;
        is_base: boolean;
        is_active: boolean;
        created_at: string | null;
        updated_at: string | null;
    };
}>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);

const openEditModal = () => {
    editModalOpen.value = true;
};

const confirmDelete = () => {
    router.delete(currencyRoutes.destroy({ currency: props.currency.id }).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

const pageActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit currency',
        icon: Pencil,
        onSelect: openEditModal,
    },
    {
        key: 'delete',
        label: 'Delete currency',
        icon: Trash2,
        onSelect: () => {
            deleteModalOpen.value = true;
        },
        destructive: true,
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Currencies', href: currencyRoutes.index() },
            { title: 'Details', href: currencyRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Currency details" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="Currency details"
            description="Detailed currency information."
            :back-href="currencyRoutes.index()"
            :actions="pageActions"
        />

        <div class="rounded-md border">
            <dl class="grid sm:grid-cols-2">
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Code</dt>
                    <dd class="font-medium">{{ currency.code }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Name</dt>
                    <dd class="font-medium">{{ currency.name }}</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Symbol</dt>
                    <dd class="font-medium">{{ currency.symbol || '—' }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">
                        Decimal places
                    </dt>
                    <dd class="font-medium">{{ currency.decimal_places }}</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Base currency</dt>
                    <dd class="font-medium">
                        {{ currency.is_base ? 'Yes' : 'No' }}
                    </dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Status</dt>
                    <dd class="font-medium">
                        {{ currency.is_active ? 'Active' : 'Inactive' }}
                    </dd>
                </div>
                <div class="p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Created at</dt>
                    <dd class="font-medium">
                        {{ currency.created_at ?? '—' }}
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-muted-foreground">Updated at</dt>
                    <dd class="font-medium">
                        {{ currency.updated_at ?? '—' }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    <CurrencyFormModal
        :open="editModalOpen"
        :currency="props.currency"
        @update:open="editModalOpen = $event"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete currency?"
        :description="`This will permanently delete ${props.currency.code}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
