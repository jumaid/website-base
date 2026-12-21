<script setup lang="ts">
import { computed } from 'vue';
import { contentWidthClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
</script>

<template>
    <section
        :class="
            cn(
                'mx-auto px-4 py-10',
                contentWidthClass(settings.width),
                settings.alignment === 'center' && 'text-center',
            )
        "
    >
        <h2
            v-if="settings.heading"
            class="mb-4 text-3xl font-semibold tracking-tight"
        >
            {{ settings.heading }}
        </h2>
        <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side (RichText) -->
        <div
            v-if="settings.content"
            class="rich-text"
            v-html="settings.content"
        />
    </section>
</template>
