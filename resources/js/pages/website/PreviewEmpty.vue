<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

/** Builder preview placeholder when a template has no published record to render with. */
defineProps<{ templateKey: string }>();
</script>

<template>
    <Head title="Preview" />

    <div class="mx-auto max-w-xl px-4 py-24 text-center text-muted-foreground">
        <p class="text-lg font-medium text-foreground">
            Nothing to preview yet
        </p>
        <p class="mt-2 text-sm">
            Publish at least one {{ templateKey }} that is visible on the
            website to preview this template.
        </p>
    </div>
</template>
