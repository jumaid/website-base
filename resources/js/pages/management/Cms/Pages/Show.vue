<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Globe2, LayoutTemplate, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ContentImagesSection from '@/components/management/cms/ContentImagesSection.vue';
import ContentStatusBadge from '@/components/management/cms/ContentStatusBadge.vue';
import PageFormModal from '@/components/management/cms/PageFormModal.vue';
import WebsiteDataFormModal from '@/components/management/WebsiteDataFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import { formatDateTime } from '@/lib/display';
import cmsPages from '@/routes/cms/pages';
import websiteBuilder from '@/routes/website-builder';
import type { CmsFormProps, CmsPermissions, ContentItem } from '@/types';

const props = defineProps<
    CmsFormProps & {
        pageItem: ContentItem;
        permissions: CmsPermissions;
    }
>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const websiteDataModalOpen = ref(false);

const pageActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit',
        icon: Pencil,
        disabled: !props.permissions.can_update,
        onSelect: () => {
            editModalOpen.value = true;
        },
    },
    {
        key: 'builder',
        label: 'Edit in builder',
        icon: LayoutTemplate,
        href: websiteBuilder.edit({
            targetType: 'page',
            target: props.pageItem.id,
        }),
    },
    {
        key: 'seo',
        label: 'Edit website data',
        icon: Globe2,
        disabled: !props.permissions.can_update,
        onSelect: () => {
            websiteDataModalOpen.value = true;
        },
    },
    ...(props.pageItem.is_system
        ? []
        : [
              {
                  key: 'delete',
                  label: 'Delete',
                  icon: Trash2,
                  destructive: true,
                  disabled: !props.permissions.can_delete,
                  onSelect: () => {
                      deleteModalOpen.value = true;
                  },
              },
          ]),
]);

const confirmDelete = () => {
    router.delete(cmsPages.destroy({ page: props.pageItem.id }).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'CMS Pages', href: cmsPages.index() },
            { title: 'Page Details', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="pageItem.title" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            :title="pageItem.title"
            :description="`/${pageItem.slug}`"
            :back-href="cmsPages.index()"
            :actions="pageActions"
        />

        <section class="rounded-md border p-4">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <ContentStatusBadge
                            :status="pageItem.status"
                            :label="pageItem.status_label"
                        />
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Publish at</dt>
                    <dd class="mt-1">
                        {{ formatDateTime(pageItem.published_at) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Created</dt>
                    <dd class="mt-1">
                        {{ formatDateTime(pageItem.created_at) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Updated</dt>
                    <dd class="mt-1">
                        {{ formatDateTime(pageItem.updated_at) }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-muted-foreground">Summary</dt>
                    <dd class="mt-1 whitespace-pre-wrap">
                        {{ pageItem.summary || '—' }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-muted-foreground">Body</dt>
                    <!-- eslint-disable vue/no-v-html -- body is sanitised server-side (RichText) -->
                    <dd
                        v-if="pageItem.body"
                        class="rich-text mt-1 max-h-96 overflow-y-auto"
                        v-html="pageItem.body"
                    />
                    <dd v-else class="mt-1">—</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-md border p-4">
            <h2 class="text-sm font-semibold">Translations</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2">Locale</th>
                            <th class="px-3 py-2">Title</th>
                            <th class="hidden px-3 py-2 md:table-cell">
                                Summary
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="translation in pageItem.translations"
                            :key="translation.locale"
                            class="border-t"
                        >
                            <td class="px-3 py-2 font-mono text-xs">
                                {{ translation.locale }}
                            </td>
                            <td class="px-3 py-2">{{ translation.title }}</td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                {{ translation.summary || '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <ContentImagesSection
            content-type="page"
            :content-id="pageItem.id"
            :images="pageItem.images ?? []"
            :can-manage="permissions.can_update"
        />
    </div>

    <PageFormModal
        v-model:open="editModalOpen"
        :page-item="pageItem"
        :languages="languages"
        :default-locale="default_locale"
        :status-options="status_options"
        :can-approve="permissions.can_approve"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <WebsiteDataFormModal
        v-model:open="websiteDataModalOpen"
        entity-type="page"
        :entity-id="pageItem.id"
        :entity-title="pageItem.title"
        entity-label="Page"
        :website-data="pageItem.website_data"
        :languages="languages"
        :default-locale="default_locale"
        :back-url="cmsPages.show({ page: pageItem.id }).url"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete page"
        :description="`Delete ${pageItem.title}? This cannot be undone.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
