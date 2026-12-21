<script setup lang="ts">
import { computed } from 'vue';
import { gridColumnsClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

type Testimonial = {
    id: string;
    quote: string;
    author: string;
    role: string;
    image: { url: string; alt: string } | null;
};

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
const items = computed(() =>
    ((settings.value.items ?? []) as Testimonial[]).filter(
        (item) => item.quote,
    ),
);
</script>

<template>
    <section v-if="items.length" class="mx-auto max-w-7xl px-4 py-12">
        <h2
            v-if="settings.heading"
            class="mb-6 text-2xl font-semibold tracking-tight"
        >
            {{ settings.heading }}
        </h2>
        <div :class="cn('grid gap-6', gridColumnsClass(settings.columns))">
            <figure
                v-for="item in items"
                :key="item.id"
                class="space-y-4 rounded-md border p-6"
            >
                <blockquote class="text-lg leading-relaxed">
                    “{{ item.quote }}”
                </blockquote>
                <figcaption class="flex items-center gap-3 text-sm">
                    <img
                        v-if="item.image?.url"
                        :src="item.image.url"
                        :alt="item.image.alt || item.author"
                        class="size-10 rounded-full object-cover"
                    />
                    <span>
                        <span class="block font-medium">{{ item.author }}</span>
                        <span v-if="item.role" class="text-muted-foreground">{{
                            item.role
                        }}</span>
                    </span>
                </figcaption>
            </figure>
        </div>
    </section>
</template>
