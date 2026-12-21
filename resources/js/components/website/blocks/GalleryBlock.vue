<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import SmartLink from '@/components/website/SmartLink.vue';
import SectionHeading from '@/components/website/blocks/SectionHeading.vue';
import { aspectClass, gridColumnsClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

type GalleryItem = {
    id: string;
    image: { url: string; alt: string } | null;
    caption: string;
    url: string;
};

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
const items = computed(() =>
    ((settings.value.images ?? []) as GalleryItem[]).filter(
        (item) => item.image?.url,
    ),
);

const current = ref(0);
const move = (step: number) => {
    const count = items.value.length;
    current.value = (current.value + step + count) % count;
};
</script>

<template>
    <section v-if="items.length" class="mx-auto max-w-7xl px-4 py-12">
        <SectionHeading :heading="settings.heading" />

        <div v-if="settings.style === 'slideshow'" class="relative">
            <figure
                :class="
                    cn(
                        'overflow-hidden rounded-md bg-muted',
                        aspectClass(settings.image_ratio) || 'aspect-video',
                    )
                "
            >
                <img
                    :src="items[current].image!.url"
                    :alt="items[current].image!.alt || items[current].caption"
                    class="size-full object-cover"
                />
            </figure>
            <p
                v-if="items[current].caption"
                class="mt-2 text-center text-sm text-muted-foreground"
            >
                {{ items[current].caption }}
            </p>
            <template v-if="items.length > 1">
                <button
                    type="button"
                    class="absolute start-3 top-1/2 -translate-y-1/2 rounded-full bg-background/80 p-2"
                    aria-label="Previous"
                    @click="move(-1)"
                >
                    <ChevronLeft class="size-5 rtl:rotate-180" />
                </button>
                <button
                    type="button"
                    class="absolute end-3 top-1/2 -translate-y-1/2 rounded-full bg-background/80 p-2"
                    aria-label="Next"
                    @click="move(1)"
                >
                    <ChevronRight class="size-5 rtl:rotate-180" />
                </button>
            </template>
        </div>

        <div
            v-else
            :class="cn('grid gap-4', gridColumnsClass(settings.columns))"
        >
            <figure v-for="item in items" :key="item.id" class="space-y-2">
                <component
                    :is="item.url ? SmartLink : 'div'"
                    v-bind="item.url ? { href: item.url } : {}"
                    :class="
                        cn(
                            'block overflow-hidden rounded-md bg-muted',
                            aspectClass(settings.image_ratio),
                        )
                    "
                >
                    <img
                        :src="item.image!.url"
                        :alt="item.image!.alt || item.caption"
                        loading="lazy"
                        class="size-full object-cover"
                    />
                </component>
                <figcaption
                    v-if="item.caption"
                    class="text-sm text-muted-foreground"
                >
                    {{ item.caption }}
                </figcaption>
            </figure>
        </div>
    </section>
</template>
