<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useStorefront } from '@/composables/useStorefront';
import type { StorefrontSeo } from '@/types';

/** Title, meta description, Open Graph, robots, canonical and hreflang alternates (WEB-011, CMS-007). */
const props = defineProps<{ title: string; seo?: StorefrontSeo | null }>();

const { shell, isPreview } = useStorefront();

const robots = computed(() => {
    if (isPreview.value) {
        return 'noindex, nofollow';
    }

    const parts = [
        props.seo?.noindex ? 'noindex' : null,
        props.seo?.nofollow ? 'nofollow' : null,
    ].filter(Boolean);

    return parts.length ? parts.join(', ') : null;
});

const canonical = computed(
    () =>
        props.seo?.canonical_url ||
        shell.value?.alternates.find(
            (alternate) => alternate.code === shell.value?.locale.code,
        )?.url ||
        null,
);

const defaultAlternate = computed(
    () =>
        shell.value?.alternates.find((alternate) => alternate.is_default)
            ?.url ?? null,
);
</script>

<template>
    <Head :title="seo?.title || title">
        <meta
            v-if="seo?.description"
            head-key="description"
            name="description"
            :content="seo.description"
        />
        <meta v-if="robots" head-key="robots" name="robots" :content="robots" />
        <meta
            head-key="og:title"
            property="og:title"
            :content="seo?.og_title || seo?.title || title"
        />
        <meta
            v-if="seo?.og_description || seo?.description"
            head-key="og:description"
            property="og:description"
            :content="seo?.og_description || seo?.description || ''"
        />
        <meta
            v-if="seo?.image"
            head-key="og:image"
            property="og:image"
            :content="seo.image"
        />
        <link
            v-if="canonical"
            head-key="canonical"
            rel="canonical"
            :href="canonical"
        />
        <link
            v-for="alternate in shell?.alternates ?? []"
            :key="alternate.code"
            :head-key="`hreflang-${alternate.code}`"
            rel="alternate"
            :hreflang="alternate.code"
            :href="alternate.url"
        />
        <link
            v-if="defaultAlternate"
            head-key="hreflang-x-default"
            rel="alternate"
            hreflang="x-default"
            :href="defaultAlternate"
        />
    </Head>
</template>
