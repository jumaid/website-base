<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import type { ContentStatus } from '@/types';

const props = defineProps<{
    status: ContentStatus;
    label: string;
}>();

const variant = computed(() => {
    switch (props.status) {
        case 'published':
            return 'default';
        case 'scheduled':
            return 'secondary';
        default:
            return 'outline';
    }
});
</script>

<template>
    <Badge :variant="variant">{{ label }}</Badge>
</template>
