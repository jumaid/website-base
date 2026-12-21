<script setup lang="ts">
import { Star, Trash2 } from '@lucide/vue';
import FileUploadField from '@/components/forms/FileUploadField.vue';
import { Button } from '@/components/ui/button';

type ImageItem = {
    id: number;
    image_url: string;
    alt: string | null;
    is_primary: boolean;
    sort_order: number;
};

const props = withDefaults(
    defineProps<{
        items: ImageItem[];
        uploading?: boolean;
        canManage?: boolean;
        uploadError?: string;
    }>(),
    {
        uploading: false,
        canManage: true,
        uploadError: '',
    },
);

const emit = defineEmits<{
    upload: [file: File];
    remove: [id: number];
    setPrimary: [id: number];
}>();

const onFileSelected = (file: File) => {
    emit('upload', file);
};
</script>

<template>
    <div class="space-y-4">
        <FileUploadField
            v-if="canManage"
            label="Upload image"
            accept="image/*"
            :disabled="uploading"
            @selected="onFileSelected"
        />

        <p v-if="uploadError" class="text-sm text-destructive">
            {{ uploadError }}
        </p>

        <div
            v-if="props.items.length > 0"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="item in props.items"
                :key="item.id"
                class="space-y-3 rounded-md border p-3"
            >
                <img
                    :src="item.image_url"
                    :alt="item.alt ?? 'Image'"
                    class="h-40 w-full rounded-md object-cover"
                />

                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs text-muted-foreground">
                        {{ item.alt ?? 'No alt text' }}
                    </p>

                    <div class="flex items-center gap-1">
                        <Button
                            v-if="canManage"
                            type="button"
                            size="sm"
                            variant="ghost"
                            :disabled="item.is_primary"
                            @click="emit('setPrimary', item.id)"
                        >
                            <Star class="size-4" />
                        </Button>

                        <Button
                            v-if="canManage"
                            type="button"
                            size="sm"
                            variant="ghost"
                            @click="emit('remove', item.id)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>

                <p
                    v-if="item.is_primary"
                    class="text-xs font-medium text-primary"
                >
                    Primary image
                </p>
            </div>
        </div>

        <p v-else class="text-sm text-muted-foreground">
            No images uploaded yet.
        </p>
    </div>
</template>
