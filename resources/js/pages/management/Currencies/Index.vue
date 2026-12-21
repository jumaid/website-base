<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import CurrencyFormModal from '@/components/management/CurrencyFormModal.vue';
import ExchangeRateFormModal from '@/components/management/ExchangeRateFormModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDate, formatNumber } from '@/lib/display';
import currencyRoutes from '@/routes/currencies';
import exchangeRateRoutes from '@/routes/exchange-rates';

type CurrencyRow = {
    id: number;
    code: string;
    name: string;
    symbol: string | null;
    decimal_places: number;
    is_base: boolean;
    is_active: boolean;
};

type ExchangeRateRow = {
    id: number;
    from_currency: string;
    to_currency: string;
    rate: string;
    rate_date: string;
    source: string | null;
};

const props = defineProps<{
    currencies: CurrencyRow[];
    exchangeRates: ExchangeRateRow[];
    filters: {
        currency_search: string;
        currency_status: string;
        exchange_search: string;
    };
}>();

const filterForm = reactive({
    currency_search: props.filters.currency_search ?? '',
    currency_status: props.filters.currency_status ?? '',
    exchange_search: props.filters.exchange_search ?? '',
});

const applyFilters = () => {
    router.get(
        currencyRoutes.index().url,
        {
            currency_search: filterForm.currency_search,
            currency_status: filterForm.currency_status,
            exchange_search: filterForm.exchange_search,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
};

useAutoApplyFilters(filterForm, applyFilters);

const createCurrencyModalOpen = ref(false);
const editCurrencyModalOpen = ref(false);
const deleteCurrencyModalOpen = ref(false);
const createExchangeRateModalOpen = ref(false);
const editExchangeRateModalOpen = ref(false);
const deleteExchangeRateModalOpen = ref(false);

const editingCurrency = ref<CurrencyRow | null>(null);
const deletingCurrency = ref<CurrencyRow | null>(null);
const editingExchangeRate = ref<ExchangeRateRow | null>(null);
const deletingExchangeRate = ref<ExchangeRateRow | null>(null);

const openCreateCurrencyModal = () => {
    createCurrencyModalOpen.value = true;
};

const openEditCurrencyModal = (currency: CurrencyRow) => {
    editingCurrency.value = currency;
    editCurrencyModalOpen.value = true;
};

const openDeleteCurrencyModal = (currency: CurrencyRow) => {
    deletingCurrency.value = currency;
    deleteCurrencyModalOpen.value = true;
};

const confirmDeleteCurrency = () => {
    if (!deletingCurrency.value) {
        return;
    }

    router.delete(
        currencyRoutes.destroy({ currency: deletingCurrency.value.id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteCurrencyModalOpen.value = false;
                deletingCurrency.value = null;
            },
        },
    );
};

const openCreateExchangeRateModal = () => {
    createExchangeRateModalOpen.value = true;
};

const openEditExchangeRateModal = (exchangeRate: ExchangeRateRow) => {
    editingExchangeRate.value = exchangeRate;
    editExchangeRateModalOpen.value = true;
};

const openDeleteExchangeRateModal = (exchangeRate: ExchangeRateRow) => {
    deletingExchangeRate.value = exchangeRate;
    deleteExchangeRateModalOpen.value = true;
};

const confirmDeleteExchangeRate = () => {
    if (!deletingExchangeRate.value) {
        return;
    }

    router.delete(
        exchangeRateRoutes.destroy({
            exchangeRate: deletingExchangeRate.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteExchangeRateModalOpen.value = false;
                deletingExchangeRate.value = null;
            },
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Currencies',
                href: currencyRoutes.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Currencies" />

    <div class="space-y-8 p-4">
        <div class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    title="Currencies"
                    description="Manage active currencies and base currency selection."
                />

                <Button class="shrink-0" @click="openCreateCurrencyModal">
                    <Plus class="size-4" />
                    <span class="hidden sm:inline">Create currency</span>
                </Button>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div class="grid gap-2 md:col-span-2">
                    <Label for="currency-search">Search currencies</Label>
                    <Input
                        id="currency-search"
                        v-model="filterForm.currency_search"
                        placeholder="Code or name"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="currency-status">Status</Label>
                    <select
                        id="currency-status"
                        v-model="filterForm.currency_status"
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
                            <th class="hidden px-4 py-3 md:table-cell">
                                Symbol
                            </th>
                            <th class="hidden px-4 py-3 lg:table-cell">
                                Decimals
                            </th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="currency in currencies"
                            :key="currency.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3 font-medium">
                                <Link
                                    :href="
                                        currencyRoutes.show({
                                            currency: currency.id,
                                        })
                                    "
                                    class="text-primary hover:underline"
                                >
                                    {{ currency.code }}
                                </Link>
                            </td>
                            <td class="px-4 py-3">{{ currency.name }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                {{ currency.symbol || '—' }}
                            </td>
                            <td class="hidden px-4 py-3 lg:table-cell">
                                {{ currency.decimal_places }}
                            </td>
                            <td class="px-4 py-3">
                                {{ currency.is_active ? 'Active' : 'Inactive' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    <RowActionsDropdown
                                        :items="[
                                            {
                                                key: `view-${currency.id}`,
                                                label: 'View currency',
                                                icon: Eye,
                                                href: currencyRoutes.show({
                                                    currency: currency.id,
                                                }),
                                            },
                                            {
                                                key: `edit-${currency.id}`,
                                                label: 'Edit currency',
                                                icon: Pencil,
                                                onSelect: () =>
                                                    openEditCurrencyModal(
                                                        currency,
                                                    ),
                                            },
                                            {
                                                key: `delete-${currency.id}`,
                                                label: 'Delete currency',
                                                icon: Trash2,
                                                onSelect: () =>
                                                    openDeleteCurrencyModal(
                                                        currency,
                                                    ),
                                                destructive: true,
                                            },
                                        ]"
                                    />
                                </div>
                            </td>
                        </tr>

                        <tr v-if="currencies.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                No currencies found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    title="Exchange rates"
                    description="Manage dated exchange rates using DECIMAL(15,4) precision."
                    variant="small"
                />

                <Button class="shrink-0" @click="openCreateExchangeRateModal">
                    <Plus class="size-4" />
                    <span class="hidden sm:inline">Create exchange rate</span>
                </Button>
            </div>

            <div class="grid gap-2">
                <Label for="exchange-search">Search exchange rates</Label>
                <Input
                    id="exchange-search"
                    v-model="filterForm.exchange_search"
                    placeholder="From, to, or source"
                />
            </div>

            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-4 py-3">Pair</th>
                            <th class="px-4 py-3">Rate</th>
                            <th class="hidden px-4 py-3 md:table-cell">Date</th>
                            <th class="hidden px-4 py-3 lg:table-cell">
                                Source
                            </th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="exchangeRate in exchangeRates"
                            :key="exchangeRate.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3 font-medium">
                                <Link
                                    :href="
                                        exchangeRateRoutes.show({
                                            exchangeRate: exchangeRate.id,
                                        })
                                    "
                                    class="text-primary hover:underline"
                                >
                                    {{ exchangeRate.from_currency }}/{{
                                        exchangeRate.to_currency
                                    }}
                                </Link>
                            </td>
                            <td class="px-4 py-3">
                                {{ formatNumber(exchangeRate.rate, 4) }}
                            </td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                {{ formatDate(exchangeRate.rate_date) }}
                            </td>
                            <td class="hidden px-4 py-3 lg:table-cell">
                                {{ exchangeRate.source || '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    <RowActionsDropdown
                                        :items="[
                                            {
                                                key: `view-${exchangeRate.id}`,
                                                label: 'View exchange rate',
                                                icon: Eye,
                                                href: exchangeRateRoutes.show({
                                                    exchangeRate:
                                                        exchangeRate.id,
                                                }),
                                            },
                                            {
                                                key: `edit-${exchangeRate.id}`,
                                                label: 'Edit exchange rate',
                                                icon: Pencil,
                                                onSelect: () =>
                                                    openEditExchangeRateModal(
                                                        exchangeRate,
                                                    ),
                                            },
                                            {
                                                key: `delete-${exchangeRate.id}`,
                                                label: 'Delete exchange rate',
                                                icon: Trash2,
                                                onSelect: () =>
                                                    openDeleteExchangeRateModal(
                                                        exchangeRate,
                                                    ),
                                                destructive: true,
                                            },
                                        ]"
                                    />
                                </div>
                            </td>
                        </tr>

                        <tr v-if="exchangeRates.length === 0">
                            <td
                                colspan="5"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                No exchange rates found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <CurrencyFormModal
        :open="createCurrencyModalOpen"
        @update:open="createCurrencyModalOpen = $event"
    />

    <CurrencyFormModal
        :open="editCurrencyModalOpen"
        :currency="editingCurrency"
        @update:open="
            editCurrencyModalOpen = $event;
            if (!$event) editingCurrency = null;
        "
    />

    <ExchangeRateFormModal
        :open="createExchangeRateModalOpen"
        @update:open="createExchangeRateModalOpen = $event"
    />

    <ExchangeRateFormModal
        :open="editExchangeRateModalOpen"
        :exchange-rate="editingExchangeRate"
        @update:open="
            editExchangeRateModalOpen = $event;
            if (!$event) editingExchangeRate = null;
        "
    />

    <ConfirmationModal
        v-model:open="deleteCurrencyModalOpen"
        title="Delete currency?"
        :description="`This will permanently delete ${deletingCurrency?.code ?? 'this currency'}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDeleteCurrency"
    />

    <ConfirmationModal
        v-model:open="deleteExchangeRateModalOpen"
        title="Delete exchange rate?"
        :description="`This will permanently delete ${deletingExchangeRate?.from_currency ?? ''}/${deletingExchangeRate?.to_currency ?? ''} rate.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDeleteExchangeRate"
    />
</template>
