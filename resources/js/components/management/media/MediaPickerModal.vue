<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { Check, ImagePlus, Loader2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { cn } from '@/lib/utils';
import media from '@/routes/media';
import type { MediaLibraryItem } from '@/types';

/** Pick (or upload) an image from the reusable media library. */
const open = defineModel<boolean>('open', { default: false });

const emit = defineEmits<{ select: [item: MediaLibraryItem] }>();

const items = ref<MediaLibraryItem[]>([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(false);
const selected = ref<MediaLibraryItem | null>(null);
const filters = ref({ search: '' });
const errorMessage = ref('');

const listHttp = useHttp<
    Record<string, never>,
    { data: MediaLibraryItem[]; current_page: number; last_page: number }
>({});
const uploadHttp = useHttp<{ images: File[] }, { data: MediaLibraryItem[] }>({
    images: [],
});

const load = async (reset = false) => {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await listHttp.get(
            media.picker({
                query: {
                    search: filters.value.search || undefined,
                    page: reset ? 1 : page.value + 1,
                },
            }).url,
        );
        items.value = reset
            ? response.data
            : [...items.value, ...response.data];
        page.value = response.current_page;
        lastPage.value = response.last_page;
    } catch {
        errorMessage.value = 'The media library could not be loaded.';
    } finally {
        loading.value = false;
    }
};

useAutoApplyFilters(filters, () => void load(true));

watch(open, (isOpen) => {
    if (isOpen) {
        selected.value = null;
        void load(true);
    }
});

const upload = async (event: Event) => {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);

    if (files.length === 0) {
        return;
    }

    uploadHttp.images = files;

    try {
        const response = await uploadHttp.post(media.store().url);
        items.value = [...response.data, ...items.value];
        selected.value = response.data[0] ?? null;
    } catch {
        const firstError = Object.values(uploadHttp.errors)[0];
        errorMessage.value =
            (Array.isArray(firstError) ? firstError[0] : firstError) ||
            'Upload failed.';
    } finally {
        (event.target as HTMLInputElement).value = '';
    }
};

const confirm = () => {
    if (selected.value) {
        emit('select', selected.value);
        open.value = false;
    }
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-4xl">
            <DialogHeader>
                <DialogTitle>Media library</DialogTitle>
                <DialogDescription
                    >Choose an image, or upload new ones. Uploaded images can be
                    reused anywhere.</DialogDescription
                >
            </DialogHeader>

            <div class="flex flex-wrap items-center gap-2">
                <Input
                    v-model="filters.search"
                    type="search"
                    placeholder="Search by name or alt text"
                    class="max-w-xs"
                />
                <label
                    class="ms-auto inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm hover:bg-accent"
                >
                    <Loader2
                        v-if="uploadHttp.processing"
                        class="size-4 animate-spin"
                    />
                    <ImagePlus v-else class="size-4" />
                    Upload images
                    <input
                        type="file"
                        accept="image/*"
                        multiple
                        class="sr-only"
                        @change="upload"
                    />
                </label>
            </div>

            <p v-if="errorMessage" class="text-sm text-destructive">
                {{ errorMessage }}
            </p>

            <div class="max-h-[55vh] overflow-y-auto">
                <div
                    class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6"
                >
                    <button
                        v-for="item in items"
                        :key="item.id"
                        type="button"
                        :title="item.name ?? ''"
                        :class="
                            cn(
                                'relative aspect-square overflow-hidden rounded-md border-2 bg-muted',
                                selected?.id === item.id
                                    ? 'border-primary'
                                    : 'border-transparent hover:border-muted-foreground/40',
                            )
                        "
                        @click="selected = item"
                        @dblclick="
                            selected = item;
                            confirm();
                        "
                    >
                        <img
                            :src="item.url"
                            :alt="item.alt ?? ''"
                            loading="lazy"
                            class="size-full object-cover"
                        />
                        <Check
                            v-if="selected?.id === item.id"
                            class="absolute end-1 top-1 size-5 rounded-full bg-primary p-0.5 text-primary-foreground"
                        />
                    </button>
                </div>
                <p
                    v-if="!loading && items.length === 0"
                    class="py-10 text-center text-sm text-muted-foreground"
                >
                    No images yet. Upload one to get started.
                </p>
                <div v-if="page < lastPage" class="mt-4 text-center">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="loading"
                        @click="load()"
                        >Load more</Button
                    >
                </div>
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="open = false"
                    >Cancel</Button
                >
                <Button type="button" :disabled="!selected" @click="confirm"
                    >Use image</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
