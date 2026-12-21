<script setup lang="ts">
import { computed } from 'vue';
import ArticleTemplate from '@/components/website/article/ArticleTemplate.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import { usePreviewBridge } from '@/composables/usePreviewBridge';
import type { ArticleCard, ArticleDetail, RenderedTemplate } from '@/types';

const props = defineProps<{
    template: RenderedTemplate;
    article: ArticleDetail;
    related_articles: ArticleCard[];
}>();

const { templateOverride } = usePreviewBridge();

const activeTemplate = computed(() => templateOverride.value ?? props.template);
</script>

<template>
    <SeoHead :title="article.title" :seo="article.seo" />

    <ArticleTemplate
        :template="activeTemplate"
        :article="article"
        :related-articles="related_articles"
    />
</template>
