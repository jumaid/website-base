<script setup lang="ts">
import { computed } from 'vue';
import SmartLink from '@/components/website/SmartLink.vue';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();

const settings = computed(() => props.section.settings);

const heightClass = computed(
    () =>
        ({
            small: 'min-h-[18rem]',
            medium: 'min-h-[28rem]',
            large: 'min-h-[36rem]',
            full: 'min-h-[calc(100svh-4rem)]',
        })[settings.value.height as string] ?? 'min-h-[28rem]',
);

const alignClass = computed(
    () =>
        ({
            start: 'items-start text-start',
            center: 'items-center text-center',
            end: 'items-end text-end',
        })[settings.value.alignment as string] ?? 'items-center text-center',
);

const hasMedia = computed(() =>
    Boolean(settings.value.image?.url || props.section.data.video_embed_url),
);
</script>

<template>
    <section
        :class="
            cn(
                'relative flex overflow-hidden',
                heightClass,
                hasMedia ? 'text-white' : 'bg-muted',
            )
        "
    >
        <img
            v-if="settings.image?.url && !section.data.video_embed_url"
            :src="settings.image.url"
            :alt="settings.image.alt"
            class="absolute inset-0 size-full object-cover"
        />
        <iframe
            v-if="section.data.video_embed_url"
            :src="`${section.data.video_embed_url}?autoplay=1&mute=1&loop=1&controls=0&background=1`"
            class="pointer-events-none absolute top-1/2 left-1/2 aspect-video min-h-full min-w-full -translate-x-1/2 -translate-y-1/2"
            allow="autoplay; encrypted-media"
            tabindex="-1"
            aria-hidden="true"
        />
        <div
            v-if="hasMedia"
            class="absolute inset-0 bg-black"
            :style="{ opacity: Number(settings.overlay ?? 35) / 100 }"
        />
        <div
            :class="
                cn(
                    'relative mx-auto flex w-full max-w-7xl flex-col justify-center gap-4 px-4 py-16',
                    alignClass,
                )
            "
        >
            <h1
                v-if="settings.heading"
                class="max-w-3xl text-4xl font-semibold tracking-tight md:text-5xl"
            >
                {{ settings.heading }}
            </h1>
            <p v-if="settings.text" class="max-w-2xl text-lg opacity-90">
                {{ settings.text }}
            </p>
            <div class="mt-2 flex flex-wrap gap-3">
                <SmartLink
                    v-if="settings.primary_label && settings.primary_url"
                    :href="settings.primary_url"
                    class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    {{ settings.primary_label }}
                </SmartLink>
                <SmartLink
                    v-if="settings.secondary_label && settings.secondary_url"
                    :href="settings.secondary_url"
                    class="rounded-md border border-current px-5 py-2.5 text-sm font-medium hover:bg-white/10"
                >
                    {{ settings.secondary_label }}
                </SmartLink>
            </div>
        </div>
    </section>
</template>
