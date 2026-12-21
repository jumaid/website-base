<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Globe2, LayoutTemplate, Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import ContentStatusBadge from '@/components/management/cms/ContentStatusBadge.vue';
import PageFormModal from '@/components/management/cms/PageFormModal.vue';
import WebsiteDataFormModal from '@/components/management/WebsiteDataFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import cmsPages from '@/routes/cms/pages';
import websiteBuilder from '@/routes/website-builder';
import type {
    CmsFormProps,
    CmsPermissions,
    ContentItem,
    Paginated,
} from '@/types';

const props = defineProps<
    CmsFormProps & {
        pages: Paginated<ContentItem>;
        filters: { search: string; status: string };
        permissions: CmsPermissions;
    }
>();

const filterForm = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

useAutoApplyFilters(filterForm, () => {
    router.get(cmsPages.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

const createModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const websiteDataModalOpen = ref(false);
const editing = ref<ContentItem | null>(null);
const deleting = ref<ContentItem | null>(null);
const websiteDataTarget = ref<ContentItem | null>(null);

const openEditModal = (pageItem: ContentItem) => {
    editing.value = pageItem;
    editModalOpen.value = true;
};

const openWebsiteDataModal = (pageItem: ContentItem) => {
    websiteDataTarget.value = pageItem;
    websiteDataModalOpen.value = true;
};

const openDeleteModal = (pageItem: ContentItem) => {
    deleting.value = pageItem;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(cmsPages.destroy({ page: deleting.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            deleting.value = null;
        },
    });
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'CMS Pages', href: cmsPages.index() }],
    },
});
</script>

<template>
    <Head title="CMS Pages" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="CMS pages"
                description="Multilingual static pages for the public website (About, Contact, FAQ, Shipping & Returns…)."
            />

            <Button
                class="shrink-0"
                :disabled="!permissions.can_create"
                @click="createModalOpen = true"
            >
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create page</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Title, slug, summary"
                />
            </div>

            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All statuses</option>
                    <option
                        v-for="option in status_options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Title</th>
                        <th class="hidden px-4 py-3 md:table-cell">Slug</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="hidden px-4 py-3 lg:table-cell">
                            Publish at
                        </th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="pageItem in pages.data"
                        :key="pageItem.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 align-top">
                            <Link
                                :href="cmsPages.show({ page: pageItem.id }).url"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ pageItem.title }}
                            </Link>
                            <p
                                class="line-clamp-1 text-xs text-muted-foreground"
                            >
                                {{ pageItem.summary || 'No summary yet.' }}
                            </p>
                        </td>
                        <td
                            class="hidden px-4 py-3 align-top font-mono text-xs md:table-cell"
                        >
                            {{ pageItem.slug }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <ContentStatusBadge
                                :status="pageItem.status"
                                :label="pageItem.status_label"
                            />
                        </td>
                        <td class="hidden px-4 py-3 align-top lg:table-cell">
                            {{ formatDateTime(pageItem.published_at) }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    aria-label="Edit page"
                                    :disabled="!permissions.can_update"
                                    @click="openEditModal(pageItem)"
                                >
                                    <Pencil class="size-4" />
                                </Button>

                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: 'view',
                                            label: 'View details',
                                            icon: Eye,
                                            href: cmsPages.show({
                                                page: pageItem.id,
                                            }),
                                        },
                                        {
                                            key: 'builder',
                                            label: 'Edit in builder',
                                            icon: LayoutTemplate,
                                            href: websiteBuilder.edit({
                                                targetType: 'page',
                                                target: pageItem.id,
                                            }),
                                        },
                                        {
                                            key: 'seo',
                                            label: 'Edit website data',
                                            icon: Globe2,
                                            disabled: !permissions.can_update,
                                            onSelect: () =>
                                                openWebsiteDataModal(pageItem),
                                        },
                                        ...(pageItem.is_system
                                            ? []
                                            : [
                                                  {
                                                      key: 'delete',
                                                      label: 'Delete',
                                                      icon: Trash2,
                                                      destructive: true,
                                                      disabled:
                                                          !permissions.can_delete,
                                                      onSelect: () =>
                                                          openDeleteModal(
                                                              pageItem,
                                                          ),
                                                  },
                                              ]),
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>

                    <tr v-if="pages.data.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No pages found for current filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="pages" />
    </div>

    <PageFormModal
        v-model:open="createModalOpen"
        :languages="languages"
        :default-locale="default_locale"
        :status-options="status_options"
        :can-approve="permissions.can_approve"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <PageFormModal
        v-model:open="editModalOpen"
        :page-item="editing"
        :languages="languages"
        :default-locale="default_locale"
        :status-options="status_options"
        :can-approve="permissions.can_approve"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <WebsiteDataFormModal
        v-model:open="websiteDataModalOpen"
        entity-type="page"
        :entity-id="websiteDataTarget?.id ?? null"
        :entity-title="websiteDataTarget?.title ?? ''"
        entity-label="Page"
        :website-data="websiteDataTarget?.website_data ?? null"
        :languages="languages"
        :default-locale="default_locale"
        :back-url="cmsPages.index().url"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete page"
        :description="`Delete ${deleting?.title ?? 'this page'}? This cannot be undone.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
