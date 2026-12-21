<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Globe2, Pencil, Plus, Star, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import ArticleFormModal from '@/components/management/cms/ArticleFormModal.vue';
import ContentStatusBadge from '@/components/management/cms/ContentStatusBadge.vue';
import WebsiteDataFormModal from '@/components/management/WebsiteDataFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import cmsArticles from '@/routes/cms/articles';
import cmsTaxonomies from '@/routes/cms/taxonomies';
import type {
    ArticleItem,
    ArticleType,
    CmsFormProps,
    CmsPermissions,
    Paginated,
    SelectOption,
} from '@/types';

const props = defineProps<
    CmsFormProps & {
        articles: Paginated<ArticleItem>;
        filters: {
            search: string;
            status: string;
            type: string;
            category: string;
            tag: string;
        };
        permissions: CmsPermissions;
        type_options: Array<{ value: ArticleType; label: string }>;
        category_options: SelectOption[];
        tag_options: SelectOption[];
    }
>();

const filterForm = reactive({ ...props.filters });

useAutoApplyFilters(filterForm, () => {
    router.get(cmsArticles.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

const createModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const websiteDataModalOpen = ref(false);
const editing = ref<ArticleItem | null>(null);
const deleting = ref<ArticleItem | null>(null);
const websiteDataTarget = ref<ArticleItem | null>(null);

const openEditModal = (article: ArticleItem) => {
    editing.value = article;
    editModalOpen.value = true;
};

const openWebsiteDataModal = (article: ArticleItem) => {
    websiteDataTarget.value = article;
    websiteDataModalOpen.value = true;
};

const openDeleteModal = (article: ArticleItem) => {
    deleting.value = article;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(cmsArticles.destroy({ article: deleting.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            deleting.value = null;
        },
    });
};

const selectClass = 'h-10 rounded-md border bg-background px-3 text-sm';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Articles', href: cmsArticles.index() }],
    },
});
</script>

<template>
    <Head title="Articles" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Articles"
                description="Blog articles, tutorials, videos and stories."
            />

            <Button
                class="shrink-0"
                :disabled="!permissions.can_create"
                @click="createModalOpen = true"
            >
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create article</span>
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="grid gap-2 sm:col-span-2 lg:col-span-1">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Title, slug, summary"
                />
            </div>
            <div class="grid gap-2">
                <Label for="type">Type</Label>
                <select
                    id="type"
                    v-model="filterForm.type"
                    :class="selectClass"
                >
                    <option value="">All types</option>
                    <option
                        v-for="option in type_options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    :class="selectClass"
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
            <div class="grid gap-2">
                <Label for="category">Category</Label>
                <select
                    id="category"
                    v-model="filterForm.category"
                    :class="selectClass"
                >
                    <option value="">All categories</option>
                    <option
                        v-for="option in category_options"
                        :key="option.value"
                        :value="String(option.value)"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="tag">Tag</Label>
                <select id="tag" v-model="filterForm.tag" :class="selectClass">
                    <option value="">All tags</option>
                    <option
                        v-for="option in tag_options"
                        :key="option.value"
                        :value="String(option.value)"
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
                        <th class="hidden px-4 py-3 md:table-cell">Type</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Category</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="hidden px-4 py-3 lg:table-cell">
                            Publish at
                        </th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="article in articles.data"
                        :key="article.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 align-top">
                            <div class="flex items-center gap-1">
                                <Star
                                    v-if="article.is_featured"
                                    class="size-3.5 shrink-0 fill-current text-amber-500"
                                    aria-label="Featured"
                                />
                                <Link
                                    :href="
                                        cmsArticles.show({
                                            article: article.id,
                                        }).url
                                    "
                                    class="font-medium text-primary hover:underline"
                                >
                                    {{ article.title }}
                                </Link>
                            </div>
                            <p
                                class="line-clamp-1 text-xs text-muted-foreground"
                            >
                                {{ article.summary || 'No summary yet.' }}
                            </p>
                        </td>
                        <td class="hidden px-4 py-3 align-top md:table-cell">
                            {{ article.article_type_label }}
                        </td>
                        <td class="hidden px-4 py-3 align-top lg:table-cell">
                            <Link
                                v-if="article.category"
                                :href="
                                    cmsArticles.index({
                                        query: {
                                            category: article.category.id,
                                        },
                                    }).url
                                "
                                class="text-primary hover:underline"
                            >
                                {{ article.category.name }}
                            </Link>
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <ContentStatusBadge
                                :status="article.status"
                                :label="article.status_label"
                            />
                        </td>
                        <td class="hidden px-4 py-3 align-top lg:table-cell">
                            {{ formatDateTime(article.published_at) }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    aria-label="Edit article"
                                    :disabled="!permissions.can_update"
                                    @click="openEditModal(article)"
                                >
                                    <Pencil class="size-4" />
                                </Button>

                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: 'view',
                                            label: 'View details',
                                            icon: Eye,
                                            href: cmsArticles.show({
                                                article: article.id,
                                            }),
                                        },
                                        {
                                            key: 'seo',
                                            label: 'Edit website data',
                                            icon: Globe2,
                                            disabled: !permissions.can_update,
                                            onSelect: () =>
                                                openWebsiteDataModal(article),
                                        },
                                        {
                                            key: 'delete',
                                            label: 'Delete',
                                            icon: Trash2,
                                            destructive: true,
                                            disabled: !permissions.can_delete,
                                            onSelect: () =>
                                                openDeleteModal(article),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>

                    <tr v-if="articles.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No articles found for current filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="articles" />

        <p class="text-xs text-muted-foreground">
            Manage
            <Link
                :href="cmsTaxonomies.index({ taxonomy: 'categories' }).url"
                class="text-primary hover:underline"
                >categories</Link
            >
            and
            <Link
                :href="cmsTaxonomies.index({ taxonomy: 'tags' }).url"
                class="text-primary hover:underline"
                >tags</Link
            >
            used to organise articles.
        </p>
    </div>

    <ArticleFormModal
        v-model:open="createModalOpen"
        :languages="languages"
        :default-locale="default_locale"
        :status-options="status_options"
        :type-options="type_options"
        :category-options="category_options"
        :tag-options="tag_options"
        :can-approve="permissions.can_approve"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <ArticleFormModal
        v-model:open="editModalOpen"
        :article="editing"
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
        :entity-id="websiteDataTarget?.id ?? null"
        :entity-title="websiteDataTarget?.title ?? ''"
        entity-label="Article"
        :website-data="websiteDataTarget?.website_data ?? null"
        :languages="languages"
        :default-locale="default_locale"
        :back-url="cmsArticles.index().url"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete article"
        :description="`Delete ${deleting?.title ?? 'this article'}? This cannot be undone.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
