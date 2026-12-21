<script setup lang="ts">
import { computed } from 'vue';
import SmartLink from '@/components/website/SmartLink.vue';
import { cn } from '@/lib/utils';
import type { BuilderSection } from '@/types';

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
const withImage = computed(
    () => settings.value.style === 'image' && settings.value.image?.url,
);
</script>

<template>
    <section class="mx-auto max-w-7xl px-4 py-12">
        <div
            :class="
                cn(
                    'relative overflow-hidden rounded-lg px-6 py-14 text-center',
                    settings.style === 'primary' &&
                        'bg-primary text-primary-foreground',
                    settings.style === 'muted' && 'bg-muted',
                    withImage && 'text-white',
                )
            "
        >
            <template v-if="withImage">
                <img
                    :src="settings.image.url"
                    :alt="settings.image.alt"
                    class="absolute inset-0 size-full object-cover"
                />
                <div class="absolute inset-0 bg-black/45" />
            </template>
            <div class="relative mx-auto max-w-2xl space-y-4">
                <h2
                    v-if="settings.heading"
                    class="text-3xl font-semibold tracking-tight"
                >
                    {{ settings.heading }}
                </h2>
                <p v-if="settings.text" class="opacity-90">
                    {{ settings.text }}
                </p>
                <SmartLink
                    v-if="settings.button_label && settings.button_url"
                    :href="settings.button_url"
                    :class="
                        cn(
                            'inline-block rounded-md px-5 py-2.5 text-sm font-medium',
                            settings.style === 'primary'
                                ? 'bg-background text-foreground'
                                : 'bg-primary text-primary-foreground',
                        )
                    "
                >
                    {{ settings.button_label }}
                </SmartLink>
            </div>
        </div>
    </section>
</template>
