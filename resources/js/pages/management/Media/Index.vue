<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Copy, ImagePlus, Pencil, Trash2 } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDate, formatNumber } from '@/lib/display';
import media from '@/routes/media';
import type { MediaLibraryItem, Paginated } from '@/types';

const props = defineProps<{
    assets: Paginated<MediaLibraryItem>;
    filters: { search: string };
    permissions: {
        can_upload: boolean;
        can_update: boolean;
        can_delete: boolean;
    };
}>();

const filterForm = reactive({ ...props.filters });

useAutoApplyFilters(filterForm, () => {
    router.get(media.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

const uploadForm = useForm<{ images: File[] }>({ images: [] });

const upload = (event: Event) => {
    const input = event.target as HTMLInputElement;
    uploadForm.images = Array.from(input.files ?? []);

    if (uploadForm.images.length === 0) {
        return;
    }

    uploadForm.post(media.store().url, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            input.value = '';
            uploadForm.reset();
        },
    });
};

const uploadError = computed(
    () =>
        uploadForm.errors.images ??
        Object.entries(uploadForm.errors).find(([key]) =>
            key.startsWith('images.'),
        )?.[1],
);

const editing = ref<MediaLibraryItem | null>(null);
const editOpen = ref(false);
const editForm = useForm({ name: '', alt: '' });

const openEdit = (item: MediaLibraryItem) => {
    editing.value = item;
    editForm.defaults({ name: item.name ?? '', alt: item.alt ?? '' });
    editForm.reset();
    editForm.clearErrors();
    editOpen.value = true;
};

const saveEdit = () => {
    if (!editing.value) {
        return;
    }

    editForm.patch(media.update({ mediaAsset: editing.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
};

const deleting = ref<MediaLibraryItem | null>(null);
const deleteOpen = ref(false);

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(media.destroy({ mediaAsset: deleting.value.id }).url, {
        preserveScroll: true,
        onFinish: () => {
            deleteOpen.value = false;
        },
    });
};

const copyUrl = async (item: MediaLibraryItem) => {
    await navigator.clipboard.writeText(item.url);
    toast.success('Image URL copied.');
};

const actionsFor = (item: MediaLibraryItem) => [
    {
        key: 'edit',
        label: 'Edit details',
        icon: Pencil,
        disabled: !props.permissions.can_update,
        onSelect: () => openEdit(item),
    },
    {
        key: 'copy',
        label: 'Copy URL',
        icon: Copy,
        onSelect: () => void copyUrl(item),
    },
    {
        key: 'delete',
        label: 'Delete',
        icon: Trash2,
        destructive: true,
        disabled: !props.permissions.can_delete,
        onSelect: () => {
            deleting.value = item;
            deleteOpen.value = true;
        },
    },
];

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Media library', href: media.index() }],
    },
});
</script>

<template>
    <Head title="Media library" />

    <div class="space-y-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Media library"
                description="Upload images once and reuse them in the website builder, pages, articles and storefront settings."
            />
            <label
                v-if="permissions.can_upload"
                class="inline-flex cursor-pointer items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
            >
                <ImagePlus class="size-4" />
                {{ uploadForm.processing ? 'Uploading…' : 'Upload images' }}
                <input
                    type="file"
                    accept="image/*"
                    multiple
                    class="sr-only"
                    :disabled="uploadForm.processing"
                    @change="upload"
                />
            </label>
        </div>
        <InputError :message="uploadError" />

        <div class="grid gap-2 sm:max-w-sm">
            <Label for="media-search">Search</Label>
            <Input
                id="media-search"
                v-model="filterForm.search"
                type="search"
                placeholder="Name, alt text or file name"
            />
        </div>

        <div
            v-if="assets.data.length"
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6"
        >
            <figure
                v-for="item in assets.data"
                :key="item.id"
                class="overflow-hidden rounded-md border"
            >
                <div class="aspect-square bg-muted">
                    <img
                        :src="item.url"
                        :alt="item.alt ?? ''"
                        loading="lazy"
                        class="size-full object-cover"
                    />
                </div>
                <figcaption
                    class="flex items-start justify-between gap-2 p-2 text-xs"
                >
                    <div class="min-w-0">
                        <p
                            class="truncate font-medium"
                            :title="item.name ?? ''"
                        >
                            {{ item.name ?? '—' }}
                        </p>
                        <p
                            class="truncate text-muted-foreground"
                            :title="item.alt ?? ''"
                        >
                            {{ item.alt || 'No alt text' }}
                        </p>
                        <p class="text-muted-foreground">
                            {{ formatDate(item.created_at) }}
                            <template v-if="item.size">
                                ·
                                {{ formatNumber(item.size / 1024, 0) }}
                                KB</template
                            >
                        </p>
                    </div>
                    <RowActionsDropdown :items="actionsFor(item)" />
                </figcaption>
            </figure>
        </div>
        <p
            v-else
            class="rounded-md border p-8 text-center text-sm text-muted-foreground"
        >
            No images found.
        </p>

        <TablePagination :pagination="assets" />
    </div>

    <ModalForm
        v-model:open="editOpen"
        :dirty="editForm.isDirty"
        :processing="editForm.processing"
        title="Edit image details"
        description="Alt text describes the image for screen readers and search engines. It applies wherever the image is used."
        @save="saveEdit"
    >
        <div class="grid gap-4">
            <img
                v-if="editing"
                :src="editing.url"
                :alt="editing.alt ?? ''"
                class="max-h-48 rounded-md object-contain"
            />
            <div class="grid gap-2">
                <Label for="media-name">Name</Label>
                <Input id="media-name" v-model="editForm.name" />
                <InputError :message="editForm.errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="media-alt">Alt text</Label>
                <Input id="media-alt" v-model="editForm.alt" />
                <InputError :message="editForm.errors.alt" />
            </div>
        </div>
    </ModalForm>

    <ConfirmationModal
        v-model:open="deleteOpen"
        title="Delete image"
        description="The image file is removed permanently. Images still used by pages, articles or layouts cannot be deleted."
        confirm-label="Delete"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
