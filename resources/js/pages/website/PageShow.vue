<script setup lang="ts">
import { computed } from 'vue';
import BuilderSections from '@/components/website/BuilderSections.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import { usePreviewBridge } from '@/composables/usePreviewBridge';
import type { BuilderSection, StorefrontPageItem } from '@/types';

const props = defineProps<{
    pageItem: StorefrontPageItem;
    sections: BuilderSection[];
}>();

const { sectionsOverride } = usePreviewBridge();

const visibleSections = computed(
    () => sectionsOverride.value ?? props.sections,
);
</script>

<template>
    <SeoHead :title="pageItem.title" :seo="pageItem.seo" />

    <header class="mx-auto max-w-4xl px-4 pt-12 pb-2">
        <h1 class="text-3xl font-semibold tracking-tight md:text-4xl">
            {{ pageItem.title }}
        </h1>
        <p v-if="pageItem.summary" class="mt-3 text-lg text-muted-foreground">
            {{ pageItem.summary }}
        </p>
    </header>

    <BuilderSections :sections="visibleSections" />
</template>
