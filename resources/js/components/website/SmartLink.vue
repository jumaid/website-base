<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { isExternalUrl } from '@/lib/storefront';

/** Inertia link for storefront paths; plain anchor for external, mailto/tel and hash links. */
const props = defineProps<{ href: string; newTab?: boolean }>();

const isPlain = computed(
    () => isExternalUrl(props.href) || /^(mailto:|tel:|#)/i.test(props.href),
);
</script>

<template>
    <a
        v-if="isPlain || newTab"
        :href="href"
        :target="newTab || isExternalUrl(href) ? '_blank' : undefined"
        :rel="newTab || isExternalUrl(href) ? 'noopener noreferrer' : undefined"
    >
        <slot />
    </a>
    <Link v-else :href="href"><slot /></Link>
</template>
