<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { useStorefront } from '@/composables/useStorefront';
import { cn } from '@/lib/utils';
import type { ArticleListingFilters } from '@/types';

const props = defineProps<{
    filters: ArticleListingFilters;
    facets: {
        categories: Array<{ slug: string; name: string; url: string }>;
        tags: Array<{ slug: string; name: string }>;
        types: Array<{ value: string; label: string }>;
    };
    layout: 'sidebar' | 'top' | 'main';
}>();

const { t, shell } = useStorefront();

const state = reactive({ q: props.filters.q, type: props.filters.type ?? '' });

const params = (overrides: Record<string, string | null | undefined>) => {
    const merged: Record<string, string | null | undefined> = {
        q: state.q,
        category: props.filters.category,
        tag: props.filters.tag,
        type: state.type,
        ...overrides,
    };

    return Object.fromEntries(
        Object.entries(merged).filter(([, value]) => value),
    ) as Record<string, string>;
};

useAutoApplyFilters(state, () => {
    router.get(shell.value.urls.blog, params({}), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const hrefWith = (overrides: Record<string, string | null>) => {
    const search = new URLSearchParams(params(overrides));

    return `${shell.value.urls.blog}${search.size ? `?${search}` : ''}`;
};
</script>

<template>
    <div
        :class="
            cn(
                'text-sm',
                layout === 'sidebar'
                    ? 'space-y-6'
                    : 'flex flex-wrap items-end gap-4',
            )
        "
    >
        <label
            class="grid gap-1.5"
            :class="layout !== 'sidebar' && 'min-w-56 flex-1'"
        >
            <span class="font-medium">{{ t('search') }}</span>
            <input
                v-model="state.q"
                type="search"
                :placeholder="t('search_articles')"
                class="rounded-md border bg-background px-3 py-2"
            />
        </label>

        <label class="grid gap-1.5">
            <span class="font-medium">{{ t('all_types') }}</span>
            <select
                v-model="state.type"
                class="rounded-md border bg-background px-3 py-2"
            >
                <option value="">{{ t('all_types') }}</option>
                <option
                    v-for="type in facets.types"
                    :key="type.value"
                    :value="type.value"
                >
                    {{ type.label }}
                </option>
            </select>
        </label>

        <div v-if="facets.categories.length" class="grid gap-1.5">
            <span class="font-medium">{{ t('categories') }}</span>
            <div
                :class="
                    layout === 'sidebar' ? 'grid gap-1' : 'flex flex-wrap gap-2'
                "
            >
                <Link
                    :href="hrefWith({ category: null })"
                    :class="
                        cn(
                            'hover:underline',
                            !filters.category && 'font-semibold',
                        )
                    "
                >
                    {{ t('all_articles') }}
                </Link>
                <Link
                    v-for="category in facets.categories"
                    :key="category.slug"
                    :href="hrefWith({ category: category.slug })"
                    :class="
                        cn(
                            'hover:underline',
                            filters.category === category.slug &&
                                'font-semibold',
                        )
                    "
                >
                    {{ category.name }}
                </Link>
            </div>
        </div>

        <div v-if="facets.tags.length" class="grid gap-1.5">
            <span class="font-medium">{{ t('tags') }}</span>
            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="tag in facets.tags"
                    :key="tag.slug"
                    :href="
                        hrefWith({
                            tag: filters.tag === tag.slug ? null : tag.slug,
                        })
                    "
                    :class="
                        cn(
                            'rounded-full border px-2.5 py-0.5',
                            filters.tag === tag.slug &&
                                'bg-foreground text-background',
                        )
                    "
                >
                    #{{ tag.name }}
                </Link>
            </div>
        </div>
    </div>
</template>
