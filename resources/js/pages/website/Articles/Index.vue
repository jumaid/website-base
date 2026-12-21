<script setup lang="ts">
import { computed } from 'vue';
import BlogTemplate from '@/components/website/blog/BlogTemplate.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import { usePreviewBridge } from '@/composables/usePreviewBridge';
import { useStorefront } from '@/composables/useStorefront';
import type {
    ArticleCard,
    ArticleListingFilters,
    RenderedTemplate,
    StorefrontPaginated,
} from '@/types';

const props = defineProps<{
    template: RenderedTemplate;
    articles: StorefrontPaginated<ArticleCard>;
    featured: ArticleCard | null;
    filters: ArticleListingFilters;
    facets: {
        categories: Array<{ slug: string; name: string; url: string }>;
        tags: Array<{ slug: string; name: string }>;
        types: Array<{ value: string; label: string }>;
    };
}>();

const { t } = useStorefront();
const { templateOverride } = usePreviewBridge();

const activeTemplate = computed(() => templateOverride.value ?? props.template);
</script>

<template>
    <SeoHead :title="t('blog')" />

    <BlogTemplate
        :template="activeTemplate"
        :articles="articles"
        :featured="featured"
        :filters="filters"
        :facets="facets"
    />
</template>
