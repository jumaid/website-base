<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import currencyRoutes from '@/routes/currencies';

type CurrencyRow = {
    id: number;
    code: string;
    name: string;
    symbol: string | null;
    decimal_places: number;
    is_base: boolean;
    is_active: boolean;
};

const props = defineProps<{
    open: boolean;
    currency?: CurrencyRow | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const isEditMode = computed(() => Boolean(props.currency));

const form = useForm({
    code: '',
    name: '',
    symbol: '',
    decimal_places: 2,
    is_base: false,
    is_active: true,
});

const resetForMode = () => {
    if (props.currency) {
        form.defaults({
            code: props.currency.code,
            name: props.currency.name,
            symbol: props.currency.symbol ?? '',
            decimal_places: props.currency.decimal_places,
            is_base: props.currency.is_base,
            is_active: props.currency.is_active,
        });
    } else {
        form.defaults({
            code: '',
            name: '',
            symbol: '',
            decimal_places: 2,
            is_base: false,
            is_active: true,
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
    if (isEditMode.value && props.currency) {
        form.patch(currencyRoutes.update({ currency: props.currency.id }).url, {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
            },
        });
    } else {
        form.post(currencyRoutes.store().url, {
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
        :title="isEditMode ? 'Edit currency' : 'Create currency'"
        :description="
            isEditMode
                ? `Update ${currency?.code ?? 'selected'} currency details.`
                : 'Add a new currency and configure defaults.'
        "
        save-label="Save"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="cur-code">Code</Label>
                <Input id="cur-code" v-model="form.code" maxlength="3" />
                <InputError :message="form.errors.code" />
            </div>

            <div class="grid gap-2">
                <Label for="cur-name">Name</Label>
                <Input id="cur-name" v-model="form.name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="cur-symbol">Symbol</Label>
                <Input id="cur-symbol" v-model="form.symbol" />
                <InputError :message="form.errors.symbol" />
            </div>

            <div class="grid gap-2">
                <Label for="cur-decimals">Decimal places</Label>
                <Input
                    id="cur-decimals"
                    v-model="form.decimal_places"
                    type="number"
                    min="0"
                    max="6"
                />
                <InputError :message="form.errors.decimal_places" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.is_base" type="checkbox" class="h-4 w-4" />
                Base currency
            </label>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Active
            </label>
        </div>
    </ModalForm>
</template>
