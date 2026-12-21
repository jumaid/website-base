<script setup lang="ts">
import { computed } from 'vue';
import ArticleCard from '@/components/website/ArticleCard.vue';
import ArticleFilters from '@/components/website/blog/ArticleFilters.vue';
import BuilderItem from '@/components/website/BuilderItem.vue';
import BuilderSections from '@/components/website/BuilderSections.vue';
import StorefrontPagination from '@/components/website/StorefrontPagination.vue';
import { useStorefront } from '@/composables/useStorefront';
import { gridColumnsClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type {
    ArticleCard as ArticleCardType,
    ArticleListingFilters,
    RenderedTemplate,
    StorefrontPaginated,
    TemplateSlot,
} from '@/types';

/** Blog listing laid out by the blog template's fixed slots. */
const props = defineProps<{
    template: RenderedTemplate;
    articles: StorefrontPaginated<ArticleCardType>;
    featured: ArticleCardType | null;
    filters: ArticleListingFilters;
    facets: {
        categories: Array<{ slug: string; name: string; url: string }>;
        tags: Array<{ slug: string; name: string }>;
        types: Array<{ value: string; label: string }>;
    };
}>();

const { t } = useStorefront();

const settings = computed(() => props.template.settings);
const slotsAt = (position: string): TemplateSlot[] =>
    props.template.slots.filter((slot) => slot.position === position);
const hasSidebar = computed(() => slotsAt('sidebar').length > 0);
const isList = computed(() => settings.value.style === 'list');
</script>

<template>
    <div>
        <BuilderSections :sections="template.sections_above" />

        <div class="mx-auto max-w-7xl space-y-8 px-4 py-8 md:py-12">
            <template v-for="area in ['top', 'body']" :key="area">
                <div v-if="area === 'top'" class="space-y-8">
                    <BuilderItem
                        v-for="slot in slotsAt('top')"
                        :id="`slot:${slot.key}`"
                        :key="slot.key"
                        :label="slot.key"
                    >
                        <h1
                            v-if="slot.key === 'header'"
                            class="text-3xl font-semibold tracking-tight md:text-4xl"
                        >
                            {{ t('blog') }}
                        </h1>
                        <ArticleCard
                            v-else-if="slot.key === 'featured' && featured"
                            :article="featured"
                            layout="list"
                            image-ratio="wide"
                        />
                        <ArticleFilters
                            v-else-if="slot.key === 'filters'"
                            :filters="filters"
                            :facets="facets"
                            layout="top"
                        />
                    </BuilderItem>
                </div>

                <div
                    v-else
                    :class="
                        cn(
                            'grid gap-8',
                            hasSidebar && 'md:grid-cols-[16rem_minmax(0,1fr)]',
                        )
                    "
                >
                    <aside v-if="hasSidebar" class="space-y-6">
                        <BuilderItem
                            v-for="slot in slotsAt('sidebar')"
                            :id="`slot:${slot.key}`"
                            :key="slot.key"
                            :label="slot.key"
                        >
                            <ArticleFilters
                                v-if="slot.key === 'filters'"
                                :filters="filters"
                                :facets="facets"
                                layout="sidebar"
                            />
                        </BuilderItem>
                    </aside>
                    <div class="min-w-0 space-y-8">
                        <BuilderItem
                            v-for="slot in slotsAt('main')"
                            :id="`slot:${slot.key}`"
                            :key="slot.key"
                            :label="slot.key"
                        >
                            <h1
                                v-if="slot.key === 'header'"
                                class="text-3xl font-semibold tracking-tight"
                            >
                                {{ t('blog') }}
                            </h1>
                            <ArticleCard
                                v-else-if="slot.key === 'featured' && featured"
                                :article="featured"
                                layout="list"
                                image-ratio="wide"
                            />
                            <ArticleFilters
                                v-else-if="slot.key === 'filters'"
                                :filters="filters"
                                :facets="facets"
                                layout="main"
                            />
                            <div
                                v-else-if="slot.key === 'article_grid'"
                                class="space-y-8"
                            >
                                <div
                                    v-if="articles.data.length"
                                    :class="
                                        cn(
                                            'grid gap-x-6 gap-y-10',
                                            isList
                                                ? 'grid-cols-1'
                                                : gridColumnsClass(
                                                      settings.columns,
                                                  ),
                                        )
                                    "
                                >
                                    <ArticleCard
                                        v-for="article in articles.data"
                                        :key="article.id"
                                        :article="article"
                                        :image-ratio="settings.image_ratio"
                                        :layout="isList ? 'list' : 'grid'"
                                    />
                                </div>
                                <p
                                    v-else
                                    class="py-12 text-center text-muted-foreground"
                                >
                                    {{ t('no_articles') }}
                                </p>
                                <StorefrontPagination
                                    :current-page="articles.current_page"
                                    :last-page="articles.last_page"
                                    :prev-page-url="articles.prev_page_url"
                                    :next-page-url="articles.next_page_url"
                                />
                            </div>
                        </BuilderItem>
                    </div>
                </div>
            </template>
        </div>

        <BuilderSections :sections="template.sections_below" />
    </div>
</template>
