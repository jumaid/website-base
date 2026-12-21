<script setup lang="ts">
import { computed } from 'vue';
import VideoEmbed from '@/components/website/VideoEmbed.vue';
import { contentWidthClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
</script>

<template>
    <section
        v-if="section.data.embed_url"
        :class="cn('mx-auto px-4 py-12', contentWidthClass(settings.width))"
    >
        <h2
            v-if="settings.heading"
            class="mb-4 text-2xl font-semibold tracking-tight"
        >
            {{ settings.heading }}
        </h2>
        <VideoEmbed
            :src="section.data.embed_url"
            :title="settings.heading || 'Video'"
        />
        <p v-if="settings.caption" class="mt-3 text-sm text-muted-foreground">
            {{ settings.caption }}
        </p>
    </section>
</template>
