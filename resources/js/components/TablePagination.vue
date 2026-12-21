<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

type PaginationMeta = {
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    pagination: PaginationMeta;
}>();

const visit = (url: string | null) => {
    if (!url) {
        return;
    }

    router.visit(url, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};
</script>

<template>
    <div
        v-if="pagination.last_page > 1"
        class="flex items-center justify-between gap-3 rounded-md border px-4 py-3"
    >
        <Button
            type="button"
            size="sm"
            variant="outline"
            :disabled="!pagination.prev_page_url"
            @click="visit(pagination.prev_page_url)"
        >
            Previous
        </Button>

        <span class="text-sm text-muted-foreground">
            Page {{ pagination.current_page }} of {{ pagination.last_page }}
        </span>

        <Button
            type="button"
            size="sm"
            variant="outline"
            :disabled="!pagination.next_page_url"
            @click="visit(pagination.next_page_url)"
        >
            Next
        </Button>
    </div>
</template>
