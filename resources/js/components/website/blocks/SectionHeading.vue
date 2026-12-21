<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useStorefront } from '@/composables/useStorefront';

defineProps<{
    heading?: string;
    subheading?: string;
    viewAllUrl?: string | null;
}>();

const { t } = useStorefront();
</script>

<template>
    <div
        v-if="heading || subheading || viewAllUrl"
        class="mb-6 flex flex-wrap items-end justify-between gap-3"
    >
        <div class="space-y-1">
            <h2 v-if="heading" class="text-2xl font-semibold tracking-tight">
                {{ heading }}
            </h2>
            <p v-if="subheading" class="text-muted-foreground">
                {{ subheading }}
            </p>
        </div>
        <Link
            v-if="viewAllUrl"
            :href="viewAllUrl"
            class="text-sm hover:underline"
        >
            {{ t('view_all') }} →
        </Link>
    </div>
</template>
