<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import ContentTaxonomyFormModal from '@/components/management/cms/ContentTaxonomyFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import cmsArticles from '@/routes/cms/articles';
import cmsTaxonomies from '@/routes/cms/taxonomies';
import type {
    CmsFormProps,
    CmsPermissions,
    ContentTaxonomy,
    ContentTaxonomyRow,
    Paginated,
} from '@/types';

const props = defineProps<
    CmsFormProps & {
        taxonomy: ContentTaxonomy;
        records: Paginated<ContentTaxonomyRow>;
        filters: { search: string };
        permissions: CmsPermissions;
    }
>();

const isCategory = computed(() => props.taxonomy === 'categories');
const title = computed(() =>
    isCategory.value ? 'Content categories' : 'Content tags',
);
const noun = computed(() => (isCategory.value ? 'category' : 'tag'));

const filterForm = reactive({ search: props.filters.search ?? '' });

useAutoApplyFilters(filterForm, () => {
    router.get(
        cmsTaxonomies.index({ taxonomy: props.taxonomy }).url,
        filterForm,
        { preserveScroll: true, preserveState: true, replace: true },
    );
});

const formModalOpen = ref(false);
const editing = ref<ContentTaxonomyRow | null>(null);
const deleting = ref<ContentTaxonomyRow | null>(null);

const openCreate = () => {
    editing.value = null;
    formModalOpen.value = true;
};

const openEdit = (record: ContentTaxonomyRow) => {
    editing.value = record;
    formModalOpen.value = true;
};

const articlesHref = (record: ContentTaxonomyRow) =>
    cmsArticles.index({
        query: isCategory.value ? { category: record.id } : { tag: record.id },
    }).url;

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(
        cmsTaxonomies.destroy({
            taxonomy: props.taxonomy,
            record: deleting.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleting.value = null;
            },
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Articles', href: cmsArticles.index() }],
    },
});
</script>

<template>
    <Head :title="title" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                :title="title"
                :description="
                    isCategory
                        ? 'Group articles into sections such as Tutorials, News or Maker stories.'
                        : 'Label articles by topic, technique or material.'
                "
            />

            <Button
                class="shrink-0"
                :disabled="!permissions.can_create"
                @click="openCreate"
            >
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create {{ noun }}</span>
            </Button>
        </div>

        <div class="flex flex-wrap items-end gap-4">
            <div class="grid flex-1 gap-2 sm:max-w-sm">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Name or slug"
                />
            </div>
            <div class="flex gap-2">
                <Button
                    as-child
                    size="sm"
                    :variant="isCategory ? 'default' : 'outline'"
                >
                    <Link
                        :href="
                            cmsTaxonomies.index({ taxonomy: 'categories' }).url
                        "
                        >Categories</Link
                    >
                </Button>
                <Button
                    as-child
                    size="sm"
                    :variant="isCategory ? 'outline' : 'default'"
                >
                    <Link :href="cmsTaxonomies.index({ taxonomy: 'tags' }).url"
                        >Tags</Link
                    >
                </Button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="hidden px-4 py-3 md:table-cell">Slug</th>
                        <th
                            v-if="isCategory"
                            class="hidden px-4 py-3 lg:table-cell"
                        >
                            Description
                        </th>
                        <th class="px-4 py-3">Articles</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="record in records.data"
                        :key="record.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 font-medium">{{ record.name }}</td>
                        <td
                            class="hidden px-4 py-3 font-mono text-xs md:table-cell"
                        >
                            {{ record.slug }}
                        </td>
                        <td
                            v-if="isCategory"
                            class="hidden px-4 py-3 text-muted-foreground lg:table-cell"
                        >
                            <span class="line-clamp-1">{{
                                record.description || '—'
                            }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <Link
                                :href="articlesHref(record)"
                                class="text-primary hover:underline"
                            >
                                {{ record.articles_count }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    :aria-label="`Edit ${noun}`"
                                    :disabled="!permissions.can_update"
                                    @click="openEdit(record)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    :aria-label="`Delete ${noun}`"
                                    :disabled="!permissions.can_delete"
                                    @click="deleting = record"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="records.data.length === 0">
                        <td
                            :colspan="isCategory ? 5 : 4"
                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No {{ isCategory ? 'categories' : 'tags' }} found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="records" />
    </div>

    <ContentTaxonomyFormModal
        v-model:open="formModalOpen"
        :taxonomy="taxonomy"
        :record="editing"
        :languages="languages"
        :default-locale="default_locale"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <ConfirmationModal
        :open="deleting !== null"
        :title="`Delete ${noun}`"
        :description="`Delete ${deleting?.name ?? ''}? Articles keep their content but lose this ${noun}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="(open: boolean) => !open && (deleting = null)"
        @confirm="confirmDelete"
    />
</template>
