<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ArticleCard from '@/components/website/ArticleCard.vue';
import BuilderItem from '@/components/website/BuilderItem.vue';
import BuilderSections from '@/components/website/BuilderSections.vue';
import VideoEmbed from '@/components/website/VideoEmbed.vue';
import { useStorefront } from '@/composables/useStorefront';
import { aspectClass, contentWidthClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type {
    ArticleCard as ArticleCardType,
    ArticleDetail,
    RenderedTemplate,
    TemplateSlot,
} from '@/types';

/** Article detail laid out by the article template's fixed slots. */
const props = defineProps<{
    template: RenderedTemplate;
    article: ArticleDetail;
    relatedArticles: ArticleCardType[];
}>();

const { t, formatDate } = useStorefront();

const settings = computed(() => props.template.settings);
const slotsAt = (position: string): TemplateSlot[] =>
    props.template.slots.filter((slot) => slot.position === position);
const featuredImage = computed(() => props.article.image);
const gallery = computed(() => props.article.images.slice(1));
</script>

<template>
    <article>
        <BuilderSections :sections="template.sections_above" />

        <div class="mx-auto max-w-7xl space-y-10 px-4 py-8 md:py-12">
            <div
                v-for="area in ['top', 'main', 'bottom']"
                :key="area"
                :class="
                    cn(
                        'space-y-8',
                        area === 'main' &&
                            cn(
                                'mx-auto',
                                contentWidthClass(settings.content_width),
                            ),
                    )
                "
            >
                <BuilderItem
                    v-for="slot in slotsAt(area)"
                    :id="`slot:${slot.key}`"
                    :key="slot.key"
                    :label="slot.key"
                >
                    <div
                        v-if="slot.key === 'featured_image' && featuredImage"
                        :class="
                            cn(
                                'overflow-hidden rounded-md bg-muted',
                                aspectClass(settings.image_ratio),
                            )
                        "
                    >
                        <img
                            :src="featuredImage.url"
                            :alt="featuredImage.alt"
                            class="size-full object-cover"
                        />
                    </div>

                    <header
                        v-else-if="slot.key === 'header'"
                        :class="
                            cn(
                                'space-y-3',
                                area === 'top' &&
                                    cn(
                                        'mx-auto',
                                        contentWidthClass(
                                            settings.content_width,
                                        ),
                                    ),
                            )
                        "
                    >
                        <p
                            class="text-sm tracking-wide text-muted-foreground uppercase"
                        >
                            <Link
                                v-if="article.category"
                                :href="article.category.url"
                                class="hover:underline"
                                >{{ article.category.name }}</Link
                            >
                            <template v-else>{{ article.type.label }}</template>
                            <template v-if="article.published_at">
                                ·
                                {{
                                    t('published_on', {
                                        date: formatDate(article.published_at),
                                    })
                                }}</template
                            >
                        </p>
                        <h1
                            class="text-3xl font-semibold tracking-tight md:text-5xl"
                        >
                            {{ article.title }}
                        </h1>
                        <p
                            v-if="article.summary"
                            class="text-lg text-muted-foreground"
                        >
                            {{ article.summary }}
                        </p>
                    </header>

                    <VideoEmbed
                        v-else-if="
                            slot.key === 'video' && article.video_embed_url
                        "
                        :src="article.video_embed_url"
                        :title="article.title"
                    />

                    <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side (RichText) -->
                    <div
                        v-else-if="slot.key === 'body' && article.body"
                        class="rich-text"
                        v-html="article.body"
                    />

                    <div
                        v-else-if="slot.key === 'gallery' && gallery.length"
                        class="grid grid-cols-2 gap-3 md:grid-cols-3"
                    >
                        <img
                            v-for="image in gallery"
                            :key="image.url"
                            :src="image.url"
                            :alt="image.alt"
                            loading="lazy"
                            class="aspect-square rounded-md object-cover"
                        />
                    </div>

                    <div
                        v-else-if="slot.key === 'tags' && article.tags.length"
                        class="flex flex-wrap gap-2 text-sm"
                    >
                        <Link
                            v-for="tag in article.tags"
                            :key="tag.slug"
                            :href="tag.url"
                            class="rounded-full border px-2.5 py-0.5 hover:bg-accent"
                        >
                            #{{ tag.name }}
                        </Link>
                    </div>

                    <section
                        v-else-if="
                            slot.key === 'related_articles' &&
                            relatedArticles.length
                        "
                        class="space-y-6"
                    >
                        <h2 class="text-2xl font-semibold tracking-tight">
                            {{ t('related_articles') }}
                        </h2>
                        <div
                            class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <ArticleCard
                                v-for="related in relatedArticles"
                                :key="related.id"
                                :article="related"
                            />
                        </div>
                    </section>
                </BuilderItem>
            </div>
        </div>

        <BuilderSections :sections="template.sections_below" />
    </article>
</template>
