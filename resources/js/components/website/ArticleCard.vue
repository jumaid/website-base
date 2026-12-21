<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { PlayCircle } from '@lucide/vue';
import { useStorefront } from '@/composables/useStorefront';
import { aspectClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { ArticleCard } from '@/types';

withDefaults(
    defineProps<{
        article: ArticleCard;
        imageRatio?: string;
        layout?: 'grid' | 'list';
    }>(),
    { imageRatio: 'landscape', layout: 'grid' },
);

const { formatDate } = useStorefront();
</script>

<template>
    <Link
        :href="article.url"
        :class="
            cn(
                'group block',
                layout === 'list' &&
                    'grid gap-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]',
            )
        "
    >
        <div
            :class="
                cn(
                    'relative overflow-hidden rounded-md bg-muted',
                    aspectClass(imageRatio) || 'aspect-[4/3]',
                )
            "
        >
            <img
                v-if="article.image"
                :src="article.image.url"
                :alt="article.image.alt"
                loading="lazy"
                class="size-full object-cover transition duration-300 group-hover:scale-[1.02]"
            />
            <PlayCircle
                v-if="article.has_video"
                class="absolute end-3 bottom-3 size-8 text-white drop-shadow"
            />
        </div>
        <div :class="cn('space-y-2', layout === 'grid' && 'mt-3')">
            <p class="text-xs tracking-wide text-muted-foreground uppercase">
                {{ article.category?.name ?? article.type.label }}
                <template v-if="article.published_at">
                    · {{ formatDate(article.published_at) }}
                </template>
            </p>
            <h3 class="text-lg leading-snug font-medium group-hover:underline">
                {{ article.title }}
            </h3>
            <p
                v-if="article.summary"
                class="line-clamp-3 text-sm text-muted-foreground"
            >
                {{ article.summary }}
            </p>
        </div>
    </Link>
</template>
