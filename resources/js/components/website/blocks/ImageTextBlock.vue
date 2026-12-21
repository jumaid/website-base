<script setup lang="ts">
import { computed } from 'vue';
import SmartLink from '@/components/website/SmartLink.vue';
import { aspectClass } from '@/lib/storefront';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);

const columnsClass = computed(
    () =>
        ({
            '40': 'md:grid-cols-[2fr_3fr]',
            '50': 'md:grid-cols-2',
            '60': 'md:grid-cols-[3fr_2fr]',
        })[settings.value.image_width as string] ?? 'md:grid-cols-2',
);
</script>

<template>
    <section class="mx-auto max-w-7xl px-4 py-12">
        <div :class="cn('grid items-center gap-8', columnsClass)">
            <div
                :class="
                    cn(
                        'overflow-hidden rounded-md bg-muted',
                        aspectClass(settings.image_ratio),
                        settings.image_position === 'end' && 'md:order-2',
                    )
                "
            >
                <img
                    v-if="settings.image?.url"
                    :src="settings.image.url"
                    :alt="settings.image.alt"
                    loading="lazy"
                    class="size-full object-cover"
                />
            </div>
            <div class="space-y-4">
                <h2
                    v-if="settings.heading"
                    class="text-3xl font-semibold tracking-tight"
                >
                    {{ settings.heading }}
                </h2>
                <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side (RichText) -->
                <div
                    v-if="settings.text"
                    class="rich-text text-muted-foreground"
                    v-html="settings.text"
                />
                <SmartLink
                    v-if="settings.button_label && settings.button_url"
                    :href="settings.button_url"
                    class="inline-block rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    {{ settings.button_label }}
                </SmartLink>
            </div>
        </div>
    </section>
</template>
