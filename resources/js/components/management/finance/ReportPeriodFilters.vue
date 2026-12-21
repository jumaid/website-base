<script setup lang="ts">
import { computed } from 'vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ReportPreset } from '@/lib/reports';

const props = withDefaults(
    defineProps<{
        presets: ReportPreset[];
        /** Hide the start date (reports "as at" one date). */
        asAt?: boolean;
    }>(),
    { asAt: false },
);

const from = defineModel<string>('from', { required: true });
const to = defineModel<string>('to', { required: true });

const selectedPreset = computed({
    get: () =>
        props.presets.find(
            (preset) =>
                preset.to === to.value &&
                (props.asAt || preset.from === from.value),
        )?.key ?? '',
    set: (key: string) => {
        const preset = props.presets.find((item) => item.key === key);

        if (preset) {
            from.value = preset.from;
            to.value = preset.to;
        }
    },
});
</script>

<template>
    <div class="contents">
        <div class="grid gap-2">
            <Label for="report-preset">Period</Label>
            <select
                id="report-preset"
                v-model="selectedPreset"
                class="h-10 rounded-md border bg-background px-3 text-sm"
            >
                <option value="">Custom dates</option>
                <option
                    v-for="preset in presets"
                    :key="preset.key"
                    :value="preset.key"
                >
                    {{ preset.label }}
                </option>
            </select>
        </div>

        <div v-if="!asAt" class="grid gap-2">
            <Label for="report-from">From</Label>
            <Input id="report-from" v-model="from" type="date" />
        </div>

        <div class="grid gap-2">
            <Label for="report-to">{{ asAt ? 'As at' : 'To' }}</Label>
            <Input id="report-to" v-model="to" type="date" />
        </div>
    </div>
</template>
