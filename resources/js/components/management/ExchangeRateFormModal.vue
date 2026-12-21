<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import exchangeRateRoutes from '@/routes/exchange-rates';

type ExchangeRateRow = {
    id: number;
    from_currency: string;
    to_currency: string;
    rate: string;
    rate_date: string | null;
    source: string | null;
};

const props = defineProps<{
    open: boolean;
    exchangeRate?: ExchangeRateRow | null;
    defaultFromCurrency?: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const isEditMode = computed(() => Boolean(props.exchangeRate));

const form = useForm({
    from_currency: '',
    to_currency: '',
    rate: '1.0000',
    rate_date: '',
    source: '',
});

const resetForMode = () => {
    if (props.exchangeRate) {
        form.defaults({
            from_currency: props.exchangeRate.from_currency,
            to_currency: props.exchangeRate.to_currency,
            rate: props.exchangeRate.rate,
            rate_date: props.exchangeRate.rate_date?.slice(0, 10) ?? '',
            source: props.exchangeRate.source ?? '',
        });
    } else {
        form.defaults({
            from_currency: props.defaultFromCurrency ?? '',
            to_currency: '',
            rate: '1.0000',
            rate_date: '',
            source: '',
        });
    }
    form.reset();
    form.clearErrors();
};

watch(
    () => props.open,
    (newVal) => {
        if (newVal) resetForMode();
    },
);

const submit = () => {
    if (isEditMode.value && props.exchangeRate) {
        form.patch(
            exchangeRateRoutes.update({ exchangeRate: props.exchangeRate.id })
                .url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    emit('update:open', false);
                    emit('saved');
                },
            },
        );
    } else {
        form.post(exchangeRateRoutes.store().url, {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
                form.reset();
            },
        });
    }
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="isEditMode ? 'Edit exchange rate' : 'Create exchange rate'"
        :description="
            isEditMode
                ? `Update ${exchangeRate?.from_currency ?? ''}/${exchangeRate?.to_currency ?? ''} rate entry.`
                : 'Add a dated exchange rate entry.'
        "
        save-label="Save"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="er-from">From currency</Label>
                <Input
                    id="er-from"
                    v-model="form.from_currency"
                    maxlength="3"
                />
                <InputError :message="form.errors.from_currency" />
            </div>

            <div class="grid gap-2">
                <Label for="er-to">To currency</Label>
                <Input id="er-to" v-model="form.to_currency" maxlength="3" />
                <InputError :message="form.errors.to_currency" />
            </div>

            <div class="grid gap-2">
                <Label for="er-rate">Rate</Label>
                <Input
                    id="er-rate"
                    v-model="form.rate"
                    type="number"
                    step="0.0001"
                    min="0.0001"
                />
                <InputError :message="form.errors.rate" />
            </div>

            <div class="grid gap-2">
                <Label for="er-date">Rate date</Label>
                <Input id="er-date" v-model="form.rate_date" type="date" />
                <InputError :message="form.errors.rate_date" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="er-source">Source</Label>
                <Input id="er-source" v-model="form.source" />
                <InputError :message="form.errors.source" />
            </div>
        </div>
    </ModalForm>
</template>
