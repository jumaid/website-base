<script setup lang="ts">
import { computed } from 'vue';
import type { BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();

const sizeClass = computed(
    () =>
        ({ sm: 'py-4', md: 'py-8', lg: 'py-14', xl: 'py-24' })[
            props.section.settings.size as string
        ] ?? 'py-8',
);
</script>

<template>
    <div :class="sizeClass" class="mx-auto max-w-7xl px-4">
        <hr v-if="section.settings.divider" />
    </div>
</template>
