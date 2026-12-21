<script setup lang="ts">
import { Check, ChevronsUpDown, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { onClickOutside } from '@vueuse/core';
import { cn } from '@/lib/utils';

export type LiveSearchSelectOption = {
    value: string | number | null;
    label: string;
    searchText?: string;
    disabled?: boolean;
};

const props = withDefaults(
    defineProps<{
        modelValue: string | number | null;
        options: LiveSearchSelectOption[];
        placeholder?: string;
        searchPlaceholder?: string;
        emptyText?: string;
        disabled?: boolean;
        clearable?: boolean;
    }>(),
    {
        placeholder: 'Select an option',
        searchPlaceholder: 'Search...',
        emptyText: 'No matches found.',
        disabled: false,
        clearable: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | number | null];
}>();

const rootRef = ref<HTMLElement | null>(null);
const open = ref(false);
const search = ref('');

onClickOutside(rootRef, () => {
    open.value = false;
});

const normalizedSearch = computed(() => search.value.trim().toLowerCase());

const selectedOption = computed(() => {
    return (
        props.options.find((option) => option.value === props.modelValue) ??
        null
    );
});

const filteredOptions = computed(() => {
    if (!normalizedSearch.value) {
        return props.options;
    }

    return props.options.filter((option) => {
        const haystack =
            `${option.label} ${option.searchText ?? ''}`.toLowerCase();
        return haystack.includes(normalizedSearch.value);
    });
});

const toggleOpen = () => {
    if (props.disabled) {
        return;
    }

    open.value = !open.value;

    if (!open.value) {
        search.value = '';
    }
};

const selectOption = (value: string | number | null) => {
    emit('update:modelValue', value);
    open.value = false;
    search.value = '';
};

const clearSelection = () => {
    emit('update:modelValue', null);
};
</script>

<template>
    <div ref="rootRef" class="relative">
        <button
            type="button"
            :disabled="disabled"
            :class="
                cn(
                    'flex h-10 w-full items-center justify-between rounded-md border bg-background px-3 text-left text-sm',
                    disabled && 'cursor-not-allowed opacity-60',
                )
            "
            @click="toggleOpen"
        >
            <span
                :class="
                    cn('truncate', !selectedOption && 'text-muted-foreground')
                "
            >
                {{ selectedOption?.label ?? placeholder }}
            </span>

            <span class="ml-2 flex items-center gap-1">
                <span
                    v-if="clearable && selectedOption && !disabled"
                    class="inline-flex size-5 cursor-pointer items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground"
                    role="button"
                    tabindex="0"
                    @click.stop="clearSelection"
                    @keydown.enter.stop.prevent="clearSelection"
                    @keydown.space.stop.prevent="clearSelection"
                >
                    <X class="size-3" />
                </span>
                <ChevronsUpDown class="size-4 text-muted-foreground" />
            </span>
        </button>

        <div
            v-if="open"
            class="absolute z-50 mt-1 w-full rounded-md border bg-popover p-2 text-popover-foreground shadow-md"
        >
            <input
                v-model="search"
                :placeholder="searchPlaceholder"
                class="h-9 w-full rounded-md border bg-background px-3 text-sm"
            />

            <div class="mt-2 max-h-60 overflow-y-auto">
                <button
                    v-for="option in filteredOptions"
                    :key="String(option.value)"
                    type="button"
                    :disabled="option.disabled"
                    :class="
                        cn(
                            'flex w-full items-center justify-between rounded px-2 py-2 text-left text-sm hover:bg-muted',
                            option.disabled && 'cursor-not-allowed opacity-50',
                        )
                    "
                    @click="selectOption(option.value)"
                >
                    <span class="truncate">{{ option.label }}</span>
                    <Check
                        v-if="selectedOption?.value === option.value"
                        class="ml-2 size-4 text-primary"
                    />
                </button>

                <p
                    v-if="filteredOptions.length === 0"
                    class="px-2 py-3 text-sm text-muted-foreground"
                >
                    {{ emptyText }}
                </p>
            </div>
        </div>
    </div>
</template>
