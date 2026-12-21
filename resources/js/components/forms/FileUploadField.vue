<script setup lang="ts">
import { ref } from 'vue';
import { Label } from '@/components/ui/label';

type Props = {
    label?: string;
    accept?: string;
    disabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    label: 'Upload file',
    accept: 'image/*',
    disabled: false,
});

const emit = defineEmits<{
    selected: [file: File];
}>();

const inputRef = ref<HTMLInputElement | null>(null);

const openPicker = () => {
    inputRef.value?.click();
};

const onChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (!file) {
        return;
    }

    emit('selected', file);
    target.value = '';
};
</script>

<template>
    <div class="grid gap-2">
        <Label>{{ label }}</Label>

        <input
            ref="inputRef"
            :accept="accept"
            :disabled="disabled"
            type="file"
            class="hidden"
            @change="onChange"
        />

        <button
            type="button"
            :disabled="disabled"
            class="inline-flex h-10 items-center justify-center rounded-md border bg-background px-3 text-sm font-medium hover:bg-muted disabled:opacity-50"
            @click="openPicker"
        >
            Choose file
        </button>
    </div>
</template>
