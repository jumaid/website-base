<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Globe2, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ArticleFormModal from '@/components/management/cms/ArticleFormModal.vue';
import ContentImagesSection from '@/components/management/cms/ContentImagesSection.vue';
import ContentStatusBadge from '@/components/management/cms/ContentStatusBadge.vue';
import WebsiteDataFormModal from '@/components/management/WebsiteDataFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import { formatDateTime } from '@/lib/display';
import cmsArticles from '@/routes/cms/articles';
import type {
    ArticleItem,
    ArticleType,
    CmsFormProps,
    CmsPermissions,
    SelectOption,
} from '@/types';

const props = defineProps<
    CmsFormProps & {
        article: ArticleItem;
        permissions: CmsPermissions;
        type_options: Array<{ value: ArticleType; label: string }>;
        category_options: SelectOption[];
        tag_options: SelectOption[];
    }
>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const websiteDataModalOpen = ref(false);

const articleActions = computed(() => [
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
        key: 'seo',
        label: 'Edit website data',
        icon: Globe2,
        disabled: !props.permissions.can_update,
        onSelect: () => {
            websiteDataModalOpen.value = true;
        },
    },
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
]);

const confirmDelete = () => {
    router.delete(cmsArticles.destroy({ article: props.article.id }).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Articles', href: cmsArticles.index() },
            { title: 'Article Details', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="article.title" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            :title="article.title"
            :description="`${article.article_type_label} · /${article.slug}`"
            :back-href="cmsArticles.index()"
            :actions="articleActions"
        />

        <section class="rounded-md border p-4">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <ContentStatusBadge
                            :status="article.status"
                            :label="article.status_label"
                        />
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Publish at</dt>
                    <dd class="mt-1">
                        {{ formatDateTime(article.published_at) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Category</dt>
                    <dd class="mt-1">
                        <Link
                            v-if="article.category"
                            :href="
                                cmsArticles.index({
                                    query: { category: article.category.id },
                                }).url
                            "
                            class="text-primary hover:underline"
                        >
                            {{ article.category.name }}
                        </Link>
                        <span v-else>—</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Featured</dt>
                    <dd class="mt-1">
                        {{ article.is_featured ? 'Yes' : 'No' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted-foreground">Tags</dt>
                    <dd class="mt-1 flex flex-wrap gap-1">
                        <Link
                            v-for="tag in article.tags"
                            :key="tag.id"
                            :href="
                                cmsArticles.index({ query: { tag: tag.id } })
                                    .url
                            "
                            class="rounded-full border px-2 py-0.5 text-xs hover:bg-muted"
                        >
                            {{ tag.name }}
                        </Link>
                        <span v-if="article.tags.length === 0">—</span>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted-foreground">Video</dt>
                    <dd class="mt-1 truncate">
                        <a
                            v-if="article.video_url"
                            :href="article.video_url"
                            target="_blank"
                            rel="noopener"
                            class="text-primary hover:underline"
                        >
                            {{ article.video_url }}
                        </a>
                        <span v-else>—</span>
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-muted-foreground">Summary</dt>
                    <dd class="mt-1 whitespace-pre-wrap">
                        {{ article.summary || '—' }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-muted-foreground">Body</dt>
                    <!-- eslint-disable vue/no-v-html -- body is sanitised server-side (RichText) -->
                    <dd
                        v-if="article.body"
                        class="rich-text mt-1 max-h-96 overflow-y-auto"
                        v-html="article.body"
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
                            v-for="translation in article.translations"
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
            content-type="article"
            :content-id="article.id"
            :images="article.images ?? []"
            :can-manage="permissions.can_update"
        />
    </div>

    <ArticleFormModal
        v-model:open="editModalOpen"
        :article="article"
        :languages="languages"
        :default-locale="default_locale"
        :status-options="status_options"
        :type-options="type_options"
        :category-options="category_options"
        :tag-options="tag_options"
        :can-approve="permissions.can_approve"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <WebsiteDataFormModal
        v-model:open="websiteDataModalOpen"
        entity-type="article"
        :entity-id="article.id"
        :entity-title="article.title"
        entity-label="Article"
        :website-data="article.website_data"
        :languages="languages"
        :default-locale="default_locale"
        :back-url="cmsArticles.show({ article: article.id }).url"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete article"
        :description="`Delete ${article.title}? This cannot be undone.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
