<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
};

const props = defineProps<{
    open: boolean;
    customer?: CustomerRow | null;
    redirectTo?: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    submitted: [];
}>();

const isEditMode = computed(() => Boolean(props.customer));

const form = useForm({
    type: 'individual',
    name: '',
    email: '',
    phone: '',
    country: '',
    notes: '',
    consent_at: '',
    redirect_to: '',
});

const toDateTimeLocalInput = (value: string | null): string => {
    if (!value) {
        return '';
    }

    const parsedDate = new Date(value);

    if (Number.isNaN(parsedDate.getTime())) {
        return '';
    }

    const offsetMilliseconds = parsedDate.getTimezoneOffset() * 60_000;

    return new Date(parsedDate.getTime() - offsetMilliseconds)
        .toISOString()
        .slice(0, 16);
};

const resetForMode = () => {
    if (props.customer) {
        form.defaults({
            type: props.customer.type,
            name: props.customer.name,
            email: props.customer.email ?? '',
            phone: props.customer.phone ?? '',
            country: props.customer.country ?? '',
            notes: props.customer.notes ?? '',
            consent_at: toDateTimeLocalInput(props.customer.consent_at),
            redirect_to: props.redirectTo ?? '',
        });
    } else {
        form.defaults({
            type: 'individual',
            name: '',
            email: '',
            phone: '',
            country: '',
            notes: '',
            consent_at: '',
            redirect_to: props.redirectTo ?? '',
        });
    }

    form.reset();
    form.clearErrors();
};

watch(
    () => props.open,
    (value) => {
        if (value) {
            resetForMode();
        }
    },
    { immediate: true },
);

watch(
    () => props.customer,
    () => {
        if (props.open) {
            resetForMode();
        }
    },
);

const submit = () => {
    if (props.customer) {
        form.patch(customerRoutes.update({ customer: props.customer.id }).url, {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('submitted');
            },
        });

        return;
    }

    form.post(customerRoutes.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
            emit('submitted');
        },
    });
};
</script>

<template>
    <ModalForm
        :open="open"
        :title="isEditMode ? 'Edit customer' : 'Create customer'"
        :description="
            isEditMode
                ? 'Update customer details and preferences.'
                : 'Add a customer profile for CRM and sales workflows.'
        "
        :save-label="isEditMode ? 'Save' : 'Create'"
        :processing="form.processing"
        :dirty="form.isDirty"
        max-width-class="sm:max-w-3xl"
        @update:open="emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="customer-type">Customer type</Label>
                <select
                    id="customer-type"
                    v-model="form.type"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="individual">Individual</option>
                    <option value="business">Business</option>
                </select>
                <InputError :message="form.errors.type" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-name">Name</Label>
                <Input id="customer-name" v-model="form.name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-email">Email</Label>
                <Input id="customer-email" v-model="form.email" type="email" />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-phone">Phone</Label>
                <Input id="customer-phone" v-model="form.phone" />
                <InputError :message="form.errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-country">Country (ISO)</Label>
                <Input
                    id="customer-country"
                    v-model="form.country"
                    maxlength="2"
                    placeholder="MV"
                />
                <InputError :message="form.errors.country" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-consent-at">Consent captured at</Label>
                <Input
                    id="customer-consent-at"
                    v-model="form.consent_at"
                    type="datetime-local"
                />
                <InputError :message="form.errors.consent_at" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="customer-notes">Notes</Label>
            <textarea
                id="customer-notes"
                v-model="form.notes"
                class="min-h-24 rounded-md border bg-background px-3 py-2 text-sm"
            />
            <InputError :message="form.errors.notes" />
        </div>
    </ModalForm>
</template>
