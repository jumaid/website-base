<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import customerRoutes from '@/routes/customers';

type AddressData = {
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
};

const props = defineProps<{
    open: boolean;
    customerId: number;
    address?: AddressData;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    submitted: [];
}>();

const isEditing = computed(() => !!props.address);

const form = useForm({
    label: '',
    recipient_name: '',
    phone: '',
    country: 'MV',
    state: '',
    city: '',
    address_line_1: '',
    address_line_2: '',
    postal_code: '',
    is_default_billing: false,
    is_default_shipping: true,
});

const resetForm = () => {
    const defaults = props.address
        ? {
              label: props.address.label ?? '',
              recipient_name: props.address.recipient_name ?? '',
              phone: props.address.phone ?? '',
              country: props.address.country ?? 'MV',
              state: props.address.state ?? '',
              city: props.address.city ?? '',
              address_line_1: props.address.address_line_1,
              address_line_2: props.address.address_line_2 ?? '',
              postal_code: props.address.postal_code ?? '',
              is_default_billing: props.address.is_default_billing,
              is_default_shipping: props.address.is_default_shipping,
          }
        : {
              label: '',
              recipient_name: '',
              phone: '',
              country: 'MV',
              state: '',
              city: '',
              address_line_1: '',
              address_line_2: '',
              postal_code: '',
              is_default_billing: false,
              is_default_shipping: true,
          };
    form.defaults(defaults);
    form.reset();
    form.clearErrors();
};

watch(
    () => props.open,
    (value) => {
        if (value) {
            resetForm();
        }
    },
    { immediate: true },
);

const submit = () => {
    if (isEditing.value && props.address) {
        form.patch(
            customerRoutes.addresses.update({
                customer: props.customerId,
                address: props.address.id,
            }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    emit('update:open', false);
                    emit('submitted');
                },
            },
        );
    } else {
        form.post(
            customerRoutes.addresses.store({ customer: props.customerId }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    emit('update:open', false);
                    emit('submitted');
                },
            },
        );
    }
};
</script>

<template>
    <ModalForm
        :open="open"
        :title="isEditing ? 'Edit address' : 'Add customer address'"
        :description="
            isEditing
                ? 'Update the address details.'
                : 'Add a billing or shipping address for this customer.'
        "
        :save-label="isEditing ? 'Save changes' : 'Add address'"
        :processing="form.processing"
        :dirty="form.isDirty"
        max-width-class="sm:max-w-3xl"
        @update:open="emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="customer-address-label">Label</Label>
                <Input id="customer-address-label" v-model="form.label" />
                <InputError :message="form.errors.label" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-address-recipient">Recipient name</Label>
                <Input
                    id="customer-address-recipient"
                    v-model="form.recipient_name"
                />
                <InputError :message="form.errors.recipient_name" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-address-phone">Phone</Label>
                <Input id="customer-address-phone" v-model="form.phone" />
                <InputError :message="form.errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-address-country">Country (ISO)</Label>
                <Input
                    id="customer-address-country"
                    v-model="form.country"
                    maxlength="2"
                />
                <InputError :message="form.errors.country" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="customer-address-line-1">Address line 1</Label>
                <Input
                    id="customer-address-line-1"
                    v-model="form.address_line_1"
                />
                <InputError :message="form.errors.address_line_1" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="customer-address-line-2">Address line 2</Label>
                <Input
                    id="customer-address-line-2"
                    v-model="form.address_line_2"
                />
                <InputError :message="form.errors.address_line_2" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-address-city">City</Label>
                <Input id="customer-address-city" v-model="form.city" />
                <InputError :message="form.errors.city" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-address-state">State</Label>
                <Input id="customer-address-state" v-model="form.state" />
                <InputError :message="form.errors.state" />
            </div>

            <div class="grid gap-2">
                <Label for="customer-address-postal">Postal code</Label>
                <Input
                    id="customer-address-postal"
                    v-model="form.postal_code"
                />
                <InputError :message="form.errors.postal_code" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_default_billing"
                        type="checkbox"
                        class="size-4"
                    />
                    Set as default billing
                </label>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_default_shipping"
                        type="checkbox"
                        class="size-4"
                    />
                    Set as default shipping
                </label>
                <InputError :message="form.errors.is_default_billing" />
                <InputError :message="form.errors.is_default_shipping" />
            </div>
        </div>
    </ModalForm>
</template>
