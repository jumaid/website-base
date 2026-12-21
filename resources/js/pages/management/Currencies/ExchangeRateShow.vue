<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ExchangeRateFormModal from '@/components/management/ExchangeRateFormModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import currencyRoutes from '@/routes/currencies';
import exchangeRateRoutes from '@/routes/exchange-rates';

const props = defineProps<{
    exchangeRate: {
        id: number;
        from_currency: string;
        to_currency: string;
        rate: string;
        rate_date: string | null;
        source: string | null;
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
    router.delete(
        exchangeRateRoutes.destroy({ exchangeRate: props.exchangeRate.id }).url,
        {
            onSuccess: () => {
                deleteModalOpen.value = false;
            },
        },
    );
};

const pageActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit exchange rate',
        icon: Pencil,
        onSelect: openEditModal,
    },
    {
        key: 'delete',
        label: 'Delete exchange rate',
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
            { title: 'Exchange rate details', href: currencyRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Exchange rate details" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="Exchange rate details"
            description="Detailed exchange rate information."
            :back-href="currencyRoutes.index()"
            :actions="pageActions"
        />

        <div class="rounded-md border">
            <dl class="grid sm:grid-cols-2">
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">From</dt>
                    <dd class="font-medium">
                        {{ exchangeRate.from_currency }}
                    </dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">To</dt>
                    <dd class="font-medium">{{ exchangeRate.to_currency }}</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Rate</dt>
                    <dd class="font-medium">{{ exchangeRate.rate }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Rate date</dt>
                    <dd class="font-medium">
                        {{ exchangeRate.rate_date ?? '—' }}
                    </dd>
                </div>
                <div class="border-b p-4 sm:col-span-2">
                    <dt class="text-xs text-muted-foreground">Source</dt>
                    <dd class="font-medium">
                        {{ exchangeRate.source || '—' }}
                    </dd>
                </div>
                <div class="p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Created at</dt>
                    <dd class="font-medium">
                        {{ exchangeRate.created_at ?? '—' }}
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-muted-foreground">Updated at</dt>
                    <dd class="font-medium">
                        {{ exchangeRate.updated_at ?? '—' }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    <ExchangeRateFormModal
        :open="editModalOpen"
        :exchange-rate="props.exchangeRate"
        @update:open="editModalOpen = $event"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete exchange rate?"
        :description="`This will permanently delete the ${props.exchangeRate.from_currency}/${props.exchangeRate.to_currency} rate.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
