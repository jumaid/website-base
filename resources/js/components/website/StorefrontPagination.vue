<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { useStorefront } from '@/composables/useStorefront';

defineProps<{
    currentPage: number;
    lastPage: number;
    prevPageUrl: string | null;
    nextPageUrl: string | null;
}>();

const { t } = useStorefront();
</script>

<template>
    <nav
        v-if="lastPage > 1"
        class="flex items-center justify-between gap-4 border-t pt-6 text-sm"
        aria-label="Pagination"
    >
        <Link
            v-if="prevPageUrl"
            :href="prevPageUrl"
            preserve-scroll
            class="inline-flex items-center gap-1 hover:underline"
        >
            <ChevronLeft class="size-4 rtl:rotate-180" /> {{ t('previous') }}
        </Link>
        <span v-else />
        <span class="text-muted-foreground">
            {{ t('page_of', { page: currentPage, total: lastPage }) }}
        </span>
        <Link
            v-if="nextPageUrl"
            :href="nextPageUrl"
            preserve-scroll
            class="inline-flex items-center gap-1 hover:underline"
        >
            {{ t('next') }} <ChevronRight class="size-4 rtl:rotate-180" />
        </Link>
        <span v-else />
    </nav>
</template>
