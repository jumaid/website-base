<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import marketingCampaigns from '@/routes/marketing-campaigns';
import type { CampaignFormOptions, CampaignRow, CampaignStatus } from '@/types';

/** Create/edit a campaign's core fields (MKT-001, MKT-002). Shared by the campaign index and show pages. */
const props = defineProps<{
    open: boolean;
    campaign?: CampaignRow | null;
    options: CampaignFormOptions;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const toInputNumber = (value: string | null | undefined) =>
    value === null || value === undefined ? '' : String(Number(value));

const buildDefaults = () => ({
    name: props.campaign?.name ?? '',
    objective: props.campaign?.objective ?? 'sales',
    status: (props.campaign?.status ?? 'planned') as CampaignStatus,
    starts_on:
        props.campaign?.starts_on ?? new Date().toISOString().slice(0, 10),
    ends_on: props.campaign?.ends_on ?? '',
    budget_amount: toInputNumber(props.campaign?.budget_amount),
    notes: props.campaign?.notes ?? '',
    platform_ids: [...(props.campaign?.platform_ids ?? [])] as number[],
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

const togglePlatform = (id: number, checked: boolean) => {
    form.platform_ids = checked
        ? [...form.platform_ids, id]
        : form.platform_ids.filter((platformId) => platformId !== id);
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.campaign) {
        form.patch(
            marketingCampaigns.update({
                marketingCampaign: props.campaign.id,
            }).url,
            options,
        );

        return;
    }

    form.post(marketingCampaigns.store().url, options);
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="campaign ? 'Edit campaign' : 'Create campaign'"
        description="Results and messages are added on the campaign page."
        save-label="Save"
        max-width-class="sm:max-w-3xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="campaign-name">Name</Label>
                <Input
                    id="campaign-name"
                    v-model="form.name"
                    placeholder="Special offer"
                />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="campaign-objective">Objective</Label>
                <select
                    id="campaign-objective"
                    v-model="form.objective"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="option in options.objective_options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="form.errors.objective" />
            </div>

            <div class="grid gap-2">
                <Label for="campaign-status">Status</Label>
                <select
                    id="campaign-status"
                    v-model="form.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="option in options.status_options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="form.errors.status" />
            </div>

            <div class="grid gap-2">
                <Label for="campaign-starts">Starts</Label>
                <Input
                    id="campaign-starts"
                    v-model="form.starts_on"
                    type="date"
                />
                <InputError :message="form.errors.starts_on" />
            </div>

            <div class="grid gap-2">
                <Label for="campaign-ends">Ends</Label>
                <Input id="campaign-ends" v-model="form.ends_on" type="date" />
                <InputError :message="form.errors.ends_on" />
            </div>

            <div class="grid gap-2">
                <Label for="campaign-budget">Budget (MVR)</Label>
                <Input
                    id="campaign-budget"
                    v-model="form.budget_amount"
                    type="number"
                    min="0"
                    step="0.01"
                    placeholder="No budget set"
                />
                <InputError :message="form.errors.budget_amount" />
            </div>

            <fieldset class="grid gap-2 sm:col-span-2">
                <legend class="text-sm font-medium">Platforms</legend>
                <div class="flex flex-wrap gap-x-4 gap-y-2">
                    <label
                        v-for="platform in options.platform_options"
                        :key="platform.value"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            class="h-4 w-4"
                            :checked="
                                form.platform_ids.includes(platform.value)
                            "
                            @change="
                                togglePlatform(
                                    platform.value,
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        {{ platform.label }}
                    </label>
                    <p
                        v-if="options.platform_options.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No active platforms. Add them under Reference Data →
                        Campaign Platforms.
                    </p>
                </div>
                <InputError :message="form.errors.platform_ids" />
            </fieldset>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="campaign-notes">Notes</Label>
                <textarea
                    id="campaign-notes"
                    v-model="form.notes"
                    rows="3"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <InputError :message="form.errors.notes" />
            </div>
        </div>
    </ModalForm>
</template>
