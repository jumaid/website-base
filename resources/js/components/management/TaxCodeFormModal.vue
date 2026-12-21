<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import taxRoutes from '@/routes/taxes';

type TaxCodeRow = {
    id: number;
    code: string;
    name: string;
    sector: string;
    rate: string;
    effective_from: string | null;
    effective_to: string | null;
    is_inclusive: boolean;
    is_active: boolean;
    reference: string | null;
};

const props = defineProps<{
    open: boolean;
    taxCode?: TaxCodeRow | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const isEditMode = computed(() => Boolean(props.taxCode));

const toDateInput = (value: string | null): string => value?.slice(0, 10) ?? '';

const form = useForm({
    code: '',
    name: '',
    sector: 'general' as 'general' | 'tourism' | 'exempt',
    rate: '0.0000',
    effective_from: '',
    effective_to: null as string | null,
    is_inclusive: false,
    is_active: true,
    reference: null as string | null,
});

const resetForMode = () => {
    if (props.taxCode) {
        form.defaults({
            code: props.taxCode.code,
            name: props.taxCode.name,
            sector: props.taxCode.sector as 'general' | 'tourism' | 'exempt',
            rate: props.taxCode.rate,
            effective_from: toDateInput(props.taxCode.effective_from),
            effective_to: toDateInput(props.taxCode.effective_to) || null,
            is_inclusive: props.taxCode.is_inclusive,
            is_active: props.taxCode.is_active,
            reference: props.taxCode.reference,
        });
    } else {
        form.defaults({
            code: '',
            name: '',
            sector: 'general',
            rate: '0.0000',
            effective_from: '',
            effective_to: null,
            is_inclusive: false,
            is_active: true,
            reference: null,
        });
    }
    form.reset();
    form.clearErrors();
};

watch(
    () => props.open,
    (newVal) => {
        if (newVal) {
            resetForMode();
        }
    },
);

const submit = () => {
    if (isEditMode.value && props.taxCode) {
        form.patch(taxRoutes.update({ taxCode: props.taxCode.id }).url, {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
            },
        });
    } else {
        form.post(taxRoutes.store().url, {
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
        :title="isEditMode ? 'Edit tax code' : 'Create tax code'"
        :description="
            isEditMode
                ? `Update ${taxCode?.code ?? 'selected'} tax code.`
                : 'Add a new GST tax code.'
        "
        save-label="Save"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="tc-code">Code</Label>
                <Input id="tc-code" v-model="form.code" placeholder="GST-GEN" />
                <InputError :message="form.errors.code" />
            </div>

            <div class="grid gap-2">
                <Label for="tc-name">Name</Label>
                <Input id="tc-name" v-model="form.name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="tc-sector">Sector</Label>
                <select
                    id="tc-sector"
                    v-model="form.sector"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="general">General</option>
                    <option value="tourism">Tourism</option>
                    <option value="exempt">Exempt</option>
                </select>
                <InputError :message="form.errors.sector" />
            </div>

            <div class="grid gap-2">
                <Label for="tc-rate">Rate (%)</Label>
                <Input
                    id="tc-rate"
                    v-model="form.rate"
                    type="number"
                    step="0.0001"
                    min="0"
                />
                <InputError :message="form.errors.rate" />
            </div>

            <div class="grid gap-2">
                <Label for="tc-effective-from">Effective from</Label>
                <Input
                    id="tc-effective-from"
                    v-model="form.effective_from"
                    type="date"
                />
                <InputError :message="form.errors.effective_from" />
            </div>

            <div class="grid gap-2">
                <Label for="tc-effective-to">Effective to</Label>
                <Input
                    id="tc-effective-to"
                    :value="form.effective_to ?? ''"
                    type="date"
                    @input="
                        (e: Event) =>
                            (form.effective_to =
                                (e.target as HTMLInputElement).value || null)
                    "
                />
                <InputError :message="form.errors.effective_to" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="tc-reference">Reference</Label>
                <Input
                    id="tc-reference"
                    :value="form.reference ?? ''"
                    @input="
                        (e: Event) =>
                            (form.reference =
                                (e.target as HTMLInputElement).value || null)
                    "
                />
                <InputError :message="form.errors.reference" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.is_inclusive"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Inclusive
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
