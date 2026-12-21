<script setup lang="ts">
import { ImageIcon, X } from '@lucide/vue';
import { ref } from 'vue';
import MediaPickerModal from '@/components/management/media/MediaPickerModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { PickedImage } from '@/types';

/** An image setting chosen from the media library; value is `{ url, alt, media_id }` or null. */
withDefaults(defineProps<{ id?: string; withAlt?: boolean }>(), {
    id: undefined,
    withAlt: true,
});

const model = defineModel<PickedImage | null>({ default: null });

const pickerOpen = ref(false);
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center gap-3">
            <button
                :id="id"
                type="button"
                class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted"
                @click="pickerOpen = true"
            >
                <img
                    v-if="model?.url"
                    :src="model.url"
                    :alt="model.alt"
                    class="size-full object-cover"
                />
                <ImageIcon v-else class="size-5 text-muted-foreground" />
            </button>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="pickerOpen = true"
                >
                    {{ model?.url ? 'Change' : 'Choose image' }}
                </Button>
                <Button
                    v-if="model?.url"
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="model = null"
                >
                    <X class="size-4" /> Remove
                </Button>
            </div>
        </div>
        <Input
            v-if="withAlt && model?.url"
            :model-value="model.alt"
            placeholder="Alt text (describe the image)"
            @update:model-value="model = { ...model!, alt: String($event) }"
        />

        <MediaPickerModal
            v-model:open="pickerOpen"
            @select="
                model = {
                    url: $event.url,
                    alt: $event.alt ?? '',
                    media_id: $event.id,
                }
            "
        />
    </div>
</template>
