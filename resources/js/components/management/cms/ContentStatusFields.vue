<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ContentStatus, ContentStatusOption } from '@/types';

const props = defineProps<{
    idPrefix: string;
    statusOptions: ContentStatusOption[];
    /** Statuses reachable from the current one; null when creating. */
    allowedStatuses: ContentStatus[] | null;
    currentStatus: ContentStatus | null;
    canApprove: boolean;
    statusError?: string;
    publishedAtError?: string;
}>();

const status = defineModel<ContentStatus>('status', { required: true });
const publishedAt = defineModel<string>('publishedAt', { required: true });

const needsApproval = (value: ContentStatus) =>
    value === 'scheduled' || value === 'published';

const selectableOptions = computed(() =>
    props.statusOptions.filter((option) => {
        if (
            props.allowedStatuses &&
            !props.allowedStatuses.includes(option.value)
        ) {
            return false;
        }

        return (
            props.canApprove ||
            !needsApproval(option.value) ||
            option.value === props.currentStatus
        );
    }),
);

const publishHint = computed(() => {
    switch (status.value) {
        case 'scheduled':
            return 'Goes live automatically at this time.';
        case 'published':
            return 'Leave blank to publish now.';
        default:
            return 'Optional — used when the content is published.';
    }
});
</script>

<template>
    <div class="contents">
        <div class="grid gap-2">
            <Label :for="`${idPrefix}-status`">Status</Label>
            <select
                :id="`${idPrefix}-status`"
                v-model="status"
                class="h-10 rounded-md border bg-background px-3 text-sm"
            >
                <option
                    v-for="option in selectableOptions"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <p v-if="!canApprove" class="text-xs text-muted-foreground">
                Publishing needs approval — submit for review when ready.
            </p>
            <InputError :message="statusError" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${idPrefix}-published-at`">Publish at</Label>
            <Input
                :id="`${idPrefix}-published-at`"
                v-model="publishedAt"
                type="datetime-local"
            />
            <p class="text-xs text-muted-foreground">{{ publishHint }}</p>
            <InputError :message="publishedAtError" />
        </div>
    </div>
</template>
