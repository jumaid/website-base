<script setup lang="ts">
import { computed } from 'vue';
import BuilderSections from '@/components/website/BuilderSections.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import { usePreviewBridge } from '@/composables/usePreviewBridge';
import { useStorefront } from '@/composables/useStorefront';
import type { BuilderSection, StorefrontPageItem } from '@/types';

const props = defineProps<{
    pageItem: StorefrontPageItem | null;
    sections: BuilderSection[];
}>();

const { shell } = useStorefront();
const { sectionsOverride } = usePreviewBridge();

const visibleSections = computed(
    () => sectionsOverride.value ?? props.sections,
);
</script>

<template>
    <SeoHead :title="pageItem?.title ?? shell.site.name" :seo="pageItem?.seo" />

    <BuilderSections :sections="visibleSections" />
</template>
