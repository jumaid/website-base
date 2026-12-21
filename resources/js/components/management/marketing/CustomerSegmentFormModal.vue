<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import customerSegments from '@/routes/customer-segments';
import type { CustomerSegmentRow, SegmentConsentRule } from '@/types';

/**
 * Create/edit a customer segment's rules (MKT-005). Customers must match every rule that is filled in. Shared by
 * the segment index and show pages.
 */
const props = defineProps<{
    open: boolean;
    segment?: CustomerSegmentRow | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const buildDefaults = () => {
    const rules = props.segment?.rules;

    return {
        name: props.segment?.name ?? '',
        description: props.segment?.description ?? '',
        rules: {
            customer_type: rules?.customer_type ?? '',
            country: rules?.country ?? '',
            has_account:
                rules?.has_account === null || rules?.has_account === undefined
                    ? ''
                    : rules.has_account
                      ? '1'
                      : '0',
            marketing_consent: (rules?.marketing_consent ??
                'consented') as SegmentConsentRule,
        },
    };
};

const form = useForm(buildDefaults());

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.defaults(buildDefaults());
            form.reset();
            form.clearErrors();
        }
    },
);

const errorFor = (key: string) =>
    (form.errors as Record<string, string | undefined>)[`rules.${key}`];

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.segment) {
        form.patch(
            customerSegments.update({ customerSegment: props.segment.id }).url,
            options,
        );

        return;
    }

    form.post(customerSegments.store().url, options);
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="segment ? 'Edit segment' : 'Create segment'"
        description="Customers must match every rule you fill in."
        save-label="Save"
        max-width-class="sm:max-w-3xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="segment-name">Name</Label>
                <Input
                    id="segment-name"
                    v-model="form.name"
                    placeholder="Overseas customers"
                />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="segment-description">Description</Label>
                <textarea
                    id="segment-description"
                    v-model="form.description"
                    rows="2"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-2">
                <Label for="segment-type">Customer type</Label>
                <select
                    id="segment-type"
                    v-model="form.rules.customer_type"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Any</option>
                    <option value="individual">Individual</option>
                    <option value="business">Business</option>
                </select>
                <InputError :message="errorFor('customer_type')" />
            </div>

            <div class="grid gap-2">
                <Label for="segment-country">Country code</Label>
                <Input
                    id="segment-country"
                    v-model="form.rules.country"
                    maxlength="2"
                    class="uppercase"
                    placeholder="MV"
                />
                <InputError :message="errorFor('country')" />
            </div>

            <div class="grid gap-2">
                <Label for="segment-account">Website account</Label>
                <select
                    id="segment-account"
                    v-model="form.rules.has_account"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Any</option>
                    <option value="1">Has an account</option>
                    <option value="0">Guest / no account</option>
                </select>
                <InputError :message="errorFor('has_account')" />
            </div>

            <div class="grid gap-2">
                <Label for="segment-consent">Marketing choice</Label>
                <select
                    id="segment-consent"
                    v-model="form.rules.marketing_consent"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="consented">Allows marketing</option>
                    <option value="opted_out">Opted out</option>
                    <option value="any">Any</option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Messages only ever reach customers who allow marketing.
                </p>
                <InputError :message="errorFor('marketing_consent')" />
            </div>
        </div>
    </ModalForm>
</template>
