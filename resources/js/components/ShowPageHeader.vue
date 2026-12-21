<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import type { Component } from 'vue';
import Heading from '@/components/Heading.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';

type ActionItem = {
    key: string;
    label: string;
    icon?: Component;
    href?: string | any;
    onSelect?: () => void;
    destructive?: boolean;
    disabled?: boolean;
};

type Props = {
    title: string;
    description?: string;
    backHref: string | any;
    actions?: ActionItem[];
};

withDefaults(defineProps<Props>(), {
    description: undefined,
    actions: () => [],
});
</script>

<template>
    <div class="flex items-center gap-3">
        <Link
            :href="typeof backHref === 'object' ? backHref.url : backHref"
            class="shrink-0 rounded-md p-1.5 text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
            aria-label="Go back"
        >
            <ArrowLeft class="size-5" />
        </Link>

        <div class="min-w-0 flex-1">
            <Heading :title="title" :description="description" />
        </div>

        <div v-if="actions && actions.length > 0" class="shrink-0">
            <RowActionsDropdown :items="actions" trigger-label="Actions" />
        </div>
    </div>
</template>
