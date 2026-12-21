<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { WorkflowTone } from '@/types';

/** Status badge for workflow records whose payload carries `status_label` + `status_tone` (fulfilments, returns). */
defineProps<{
    label: string;
    tone: WorkflowTone;
}>();
</script>

<template>
    <Badge :variant="tone">{{ label }}</Badge>
</template>
