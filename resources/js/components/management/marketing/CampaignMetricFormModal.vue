<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import marketingCampaigns from '@/routes/marketing-campaigns';
import type { CampaignMetricRow, ValueOption } from '@/types';

/** Record or correct campaign results entered by hand (MKT-004). */
const props = defineProps<{
    open: boolean;
    campaignId: number;
    metric?: CampaignMetricRow | null;
    platformOptions: ValueOption<number>[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const toInput = (value: string | number | null | undefined) =>
    value === null || value === undefined ? '' : String(Number(value));

const figures = [
    { key: 'impressions', label: 'Impressions' },
    { key: 'reach', label: 'Reach' },
    { key: 'clicks', label: 'Clicks' },
    { key: 'engagements', label: 'Engagements' },
    { key: 'orders', label: 'Orders' },
] as const;

const buildDefaults = () => ({
    campaign_platform_id: (props.metric?.campaign_platform_id ?? null) as
        | number
        | string
        | null,
    recorded_on:
        props.metric?.recorded_on ?? new Date().toISOString().slice(0, 10),
    impressions: toInput(props.metric?.impressions),
    reach: toInput(props.metric?.reach),
    clicks: toInput(props.metric?.clicks),
    engagements: toInput(props.metric?.engagements),
    orders: toInput(props.metric?.orders),
    revenue: toInput(props.metric?.revenue),
    notes: props.metric?.notes ?? '',
});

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

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.metric) {
        form.patch(
            marketingCampaigns.metrics.update({
                marketingCampaign: props.campaignId,
                campaignMetric: props.metric.id,
            }).url,
            options,
        );

        return;
    }

    form.post(
        marketingCampaigns.metrics.store({
            marketingCampaign: props.campaignId,
        }).url,
        options,
    );
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="metric ? 'Edit results' : 'Record results'"
        description="Copy the figures from the platform's insights. Leave a figure blank if you don't have it."
        save-label="Save"
        max-width-class="sm:max-w-2xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="metric-date">Date</Label>
                <Input
                    id="metric-date"
                    v-model="form.recorded_on"
                    type="date"
                />
                <InputError :message="form.errors.recorded_on" />
            </div>

            <div class="grid gap-2">
                <Label>Platform</Label>
                <LiveSearchSelect
                    v-model="form.campaign_platform_id"
                    :options="platformOptions"
                    placeholder="All platforms"
                    clearable
                />
                <InputError :message="form.errors.campaign_platform_id" />
            </div>

            <div v-for="figure in figures" :key="figure.key" class="grid gap-2">
                <Label :for="`metric-${figure.key}`">{{ figure.label }}</Label>
                <Input
                    :id="`metric-${figure.key}`"
                    v-model="form[figure.key]"
                    type="number"
                    min="0"
                    step="1"
                />
                <InputError :message="form.errors[figure.key]" />
            </div>

            <div class="grid gap-2">
                <Label for="metric-revenue">Revenue (MVR)</Label>
                <Input
                    id="metric-revenue"
                    v-model="form.revenue"
                    type="number"
                    min="0"
                    step="0.01"
                />
                <InputError :message="form.errors.revenue" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="metric-notes">Notes</Label>
                <textarea
                    id="metric-notes"
                    v-model="form.notes"
                    rows="2"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <InputError :message="form.errors.notes" />
            </div>
        </div>
    </ModalForm>
</template>
