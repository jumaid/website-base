<script setup lang="ts">
import { computed } from 'vue';
import ArticleCard from '@/components/website/ArticleCard.vue';
import SectionHeading from '@/components/website/blocks/SectionHeading.vue';
import { gridColumnsClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { ArticleCard as ArticleCardType, BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
const articles = computed(
    () => (props.section.data.articles ?? []) as ArticleCardType[],
);
</script>

<template>
    <section v-if="articles.length" class="mx-auto max-w-7xl px-4 py-12">
        <SectionHeading
            :heading="settings.heading"
            :view-all-url="section.data.view_all_url"
        />
        <div
            :class="
                cn('grid gap-x-6 gap-y-10', gridColumnsClass(settings.columns))
            "
        >
            <ArticleCard
                v-for="article in articles"
                :key="article.id"
                :article="article"
            />
        </div>
    </section>
</template>
