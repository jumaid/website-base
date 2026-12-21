<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import languageRoutes from '@/routes/languages';

type LanguageRow = {
    id: number;
    code: string;
    name: string;
    native_name: string;
    is_rtl: boolean;
    is_active: boolean;
    is_default: boolean;
};

const props = defineProps<{
    languages: LanguageRow[];
    filters: {
        search: string;
        status: string;
    };
}>();

const filterForm = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

const applyFilters = () => {
    router.get(
        languageRoutes.index().url,
        {
            search: filterForm.search,
            status: filterForm.status,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
};

useAutoApplyFilters(filterForm, applyFilters);

const createModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const editing = ref<LanguageRow | null>(null);
const deleting = ref<LanguageRow | null>(null);

const createForm = useForm({
    code: '',
    name: '',
    native_name: '',
    is_rtl: false,
    is_active: true,
    is_default: false,
});

const editForm = useForm({
    code: '',
    name: '',
    native_name: '',
    is_rtl: false,
    is_active: true,
    is_default: false,
});

const openCreateModal = () => {
    createForm.defaults({
        code: '',
        name: '',
        native_name: '',
        is_rtl: false,
        is_active: true,
        is_default: false,
    });
    createForm.reset();
    createForm.clearErrors();
    createModalOpen.value = true;
};

const openEditModal = (row: LanguageRow) => {
    editing.value = row;

    editForm.defaults({
        code: row.code,
        name: row.name,
        native_name: row.native_name,
        is_rtl: row.is_rtl,
        is_active: row.is_active,
        is_default: row.is_default,
    });
    editForm.reset();
    editForm.clearErrors();
    editModalOpen.value = true;
};

const submitCreate = () => {
    createForm.post(languageRoutes.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            createModalOpen.value = false;
            createForm.reset();
        },
    });
};

const submitEdit = () => {
    if (!editing.value) {
        return;
    }

    editForm.patch(languageRoutes.update({ language: editing.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            editModalOpen.value = false;
            editing.value = null;
        },
    });
};

const openDeleteModal = (row: LanguageRow) => {
    deleting.value = row;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(languageRoutes.destroy({ language: deleting.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            deleting.value = null;
        },
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Languages',
                href: languageRoutes.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Languages" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Languages"
                description="Manage available locales, default language, and RTL behavior."
            />

            <Button class="shrink-0" @click="openCreateModal">
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create language</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Code, name, or native name"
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
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="hidden px-4 py-3 md:table-cell">Native</th>
                        <th class="hidden px-4 py-3 lg:table-cell">
                            Direction
                        </th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="language in languages"
                        :key="language.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 font-medium">
                            {{ language.code }}
                        </td>
                        <td class="px-4 py-3">
                            {{ language.name }}
                            <span
                                v-if="language.is_default"
                                class="ml-2 text-xs text-muted-foreground"
                            >
                                (default)
                            </span>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{ language.native_name }}
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ language.is_rtl ? 'RTL' : 'LTR' }}
                        </td>
                        <td class="px-4 py-3">
                            {{ language.is_active ? 'Active' : 'Inactive' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `edit-${language.id}`,
                                            label: 'Edit language',
                                            icon: Pencil,
                                            onSelect: () =>
                                                openEditModal(language),
                                        },
                                        {
                                            key: `delete-${language.id}`,
                                            label: 'Delete language',
                                            icon: Trash2,
                                            onSelect: () =>
                                                openDeleteModal(language),
                                            destructive: true,
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="languages.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No languages found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <ModalForm
        v-model:open="createModalOpen"
        :dirty="createForm.isDirty"
        :processing="createForm.processing"
        title="Create language"
        description="Add a language for multilingual storefront content."
        save-label="Save"
        @save="submitCreate"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="create-code">Code</Label>
                <Input
                    id="create-code"
                    v-model="createForm.code"
                    placeholder="en"
                />
                <InputError :message="createForm.errors.code" />
            </div>

            <div class="grid gap-2">
                <Label for="create-name">Name</Label>
                <Input
                    id="create-name"
                    v-model="createForm.name"
                    placeholder="English"
                />
                <InputError :message="createForm.errors.name" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="create-native-name">Native name</Label>
                <Input
                    id="create-native-name"
                    v-model="createForm.native_name"
                    placeholder="English"
                />
                <InputError :message="createForm.errors.native_name" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="createForm.is_rtl"
                    type="checkbox"
                    class="h-4 w-4"
                />
                RTL language
            </label>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="createForm.is_active"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Active
            </label>

            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input
                    v-model="createForm.is_default"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Default language
            </label>
        </div>
    </ModalForm>

    <ModalForm
        v-model:open="editModalOpen"
        :dirty="editForm.isDirty"
        :processing="editForm.processing"
        title="Edit language"
        description="Update language settings."
        save-label="Save"
        @save="submitEdit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="edit-code">Code</Label>
                <Input
                    id="edit-code"
                    v-model="editForm.code"
                    placeholder="en"
                />
                <InputError :message="editForm.errors.code" />
            </div>

            <div class="grid gap-2">
                <Label for="edit-name">Name</Label>
                <Input
                    id="edit-name"
                    v-model="editForm.name"
                    placeholder="English"
                />
                <InputError :message="editForm.errors.name" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="edit-native-name">Native name</Label>
                <Input
                    id="edit-native-name"
                    v-model="editForm.native_name"
                    placeholder="English"
                />
                <InputError :message="editForm.errors.native_name" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="editForm.is_rtl"
                    type="checkbox"
                    class="h-4 w-4"
                />
                RTL language
            </label>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="editForm.is_active"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Active
            </label>

            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input
                    v-model="editForm.is_default"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Default language
            </label>
        </div>
    </ModalForm>

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete language"
        description="Are you sure you want to delete this language?"
        confirm-label="Delete"
        confirm-variant="destructive"
        @confirm="confirmDelete"
    />
</template>
