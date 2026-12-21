<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import { Button } from '@/components/ui/button';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        placeholder?: string;
        emptyText?: string;
        disabled?: boolean;
    }>(),
    {
        placeholder: 'Add…',
        emptyText: 'No more options.',
        disabled: false,
    },
);

/** Selected ids, in the order they were added. */
const selected = defineModel<number[]>({ required: true });

const pending = ref<number | string | null>(null);

const available = computed(() =>
    props.options.filter(
        (option) => !selected.value.includes(Number(option.value)),
    ),
);

const labelFor = (id: number) =>
    props.options.find((option) => Number(option.value) === id)?.label ??
    `#${id}`;

watch(pending, (value) => {
    if (value === null || value === '') {
        return;
    }

    selected.value = [...selected.value, Number(value)];
    pending.value = null;
});

const remove = (id: number) => {
    selected.value = selected.value.filter((selectedId) => selectedId !== id);
};
</script>

<template>
    <div class="grid gap-2">
        <LiveSearchSelect
            v-model="pending"
            :options="available"
            :placeholder="placeholder"
            :empty-text="emptyText"
            :disabled="disabled"
        />
        <div v-if="selected.length" class="flex flex-wrap gap-1">
            <span
                v-for="id in selected"
                :key="id"
                class="inline-flex items-center gap-1 rounded-full border py-0.5 pr-1 pl-2 text-xs"
            >
                {{ labelFor(id) }}
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="size-4 text-muted-foreground"
                    :aria-label="`Remove ${labelFor(id)}`"
                    :disabled="disabled"
                    @click="remove(id)"
                >
                    <X class="size-3" />
                </Button>
            </span>
        </div>
    </div>
</template>
