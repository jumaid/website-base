<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Library } from '@lucide/vue';
import { ref } from 'vue';
import MediaImageGallery from '@/components/forms/MediaImageGallery.vue';
import Heading from '@/components/Heading.vue';
import MediaPickerModal from '@/components/management/media/MediaPickerModal.vue';
import { Button } from '@/components/ui/button';
import cmsImages from '@/routes/cms/images';
import type { ContentImage, MediaLibraryItem } from '@/types';

const props = defineProps<{
    contentType: 'page' | 'article';
    contentId: number;
    images: ContentImage[];
    canManage: boolean;
}>();

const uploadForm = useForm<{ image: File | null }>({ image: null });

const upload = (file: File) => {
    uploadForm.image = file;
    uploadForm.post(
        cmsImages.store({
            contentType: props.contentType,
            contentId: props.contentId,
        }).url,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                uploadForm.reset();
                uploadForm.clearErrors();
            },
        },
    );
};

const setPrimary = (imageId: number) => {
    router.patch(
        cmsImages.primary({ mediaAsset: imageId }).url,
        {},
        { preserveScroll: true },
    );
};

const pickerOpen = ref(false);

const attachFromLibrary = (item: MediaLibraryItem) => {
    router.post(
        cmsImages.attach({
            contentType: props.contentType,
            contentId: props.contentId,
        }).url,
        { media_id: item.id },
        { preserveScroll: true },
    );
};

const remove = (imageId: number) => {
    router.delete(cmsImages.destroy({ mediaAsset: imageId }).url, {
        preserveScroll: true,
    });
};
</script>

<template>
    <section class="space-y-4 rounded-md border p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                title="Images"
                variant="small"
                description="The starred image is the featured image used in listings and social sharing."
            />
            <Button
                v-if="canManage"
                type="button"
                size="sm"
                variant="outline"
                @click="pickerOpen = true"
            >
                <Library class="size-4" /> Choose from library
            </Button>
        </div>

        <MediaImageGallery
            :items="images"
            :uploading="uploadForm.processing"
            :upload-error="uploadForm.errors.image"
            :can-manage="canManage"
            @upload="upload"
            @set-primary="setPrimary"
            @remove="remove"
        />

        <MediaPickerModal
            v-model:open="pickerOpen"
            @select="attachFromLibrary"
        />
    </section>
</template>
