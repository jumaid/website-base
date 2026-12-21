<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import type { BuilderSection } from '@/types';

type FaqItem = { id: string; question: string; answer: string };

const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);
const items = computed(() =>
    ((settings.value.items ?? []) as FaqItem[]).filter((item) => item.question),
);
</script>

<template>
    <section v-if="items.length" class="mx-auto max-w-3xl px-4 py-12">
        <h2
            v-if="settings.heading"
            class="mb-6 text-2xl font-semibold tracking-tight"
        >
            {{ settings.heading }}
        </h2>
        <div class="divide-y rounded-md border">
            <details v-for="item in items" :key="item.id" class="group px-4">
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 font-medium"
                >
                    {{ item.question }}
                    <ChevronDown
                        class="size-4 shrink-0 transition group-open:rotate-180"
                    />
                </summary>
                <p class="pb-4 whitespace-pre-line text-muted-foreground">
                    {{ item.answer }}
                </p>
            </details>
        </div>
    </section>
</template>
