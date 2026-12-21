<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import referenceDataRoutes from '@/routes/reference-data';

type ResourceOption = {
    key: string;
    label: string;
    supports_status: boolean;
    defaults: Record<string, unknown>;
};

type RecordRow = {
    id: number;
    [key: string]: unknown;
};

type PaginatedRecords = {
    data: RecordRow[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    resource: string;
    resources: ResourceOption[];
    records: PaginatedRecords;
    filters: {
        search: string;
        status: string;
    };
}>();

const fieldConfig: Record<
    string,
    Array<{ key: string; label: string; type: 'text' | 'number' | 'checkbox' }>
> = {
    'numbering-sequences': [
        { key: 'entity_type', label: 'Entity type', type: 'text' },
        { key: 'prefix', label: 'Prefix', type: 'text' },
        { key: 'next_number', label: 'Next number', type: 'number' },
        { key: 'padding', label: 'Padding', type: 'number' },
    ],
    'payment-methods': [
        { key: 'code', label: 'Code', type: 'text' },
        { key: 'name', label: 'Name', type: 'text' },
        { key: 'method_type', label: 'Method type', type: 'text' },
        { key: 'is_active', label: 'Active', type: 'checkbox' },
    ],
    'campaign-platforms': [
        { key: 'code', label: 'Code', type: 'text' },
        { key: 'name', label: 'Name', type: 'text' },
        { key: 'is_active', label: 'Active', type: 'checkbox' },
    ],
};

const resourceMap = computed(
    () =>
        new Map(
            props.resources.map((resourceOption) => [
                resourceOption.key,
                resourceOption,
            ]),
        ),
);

const currentResource = computed(() =>
    resourceMap.value.get(filterForm.resource),
);
const currentFields = computed(() => fieldConfig[filterForm.resource] ?? []);

const filterForm = reactive({
    resource: props.resource,
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

const applyFilters = () => {
    router.get(
        referenceDataRoutes.index().url,
        {
            resource: filterForm.resource,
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
const editing = ref<RecordRow | null>(null);
const deleting = ref<RecordRow | null>(null);

const createForm = useForm<any>({});
const editForm = useForm<any>({});

const resetCreateForm = () => {
    const defaults = {
        ...(currentResource.value?.defaults as Record<string, unknown>),
    };
    createForm.defaults(defaults);
    createForm.reset();
    createForm.clearErrors();
};

const openCreateModal = () => {
    resetCreateForm();
    createModalOpen.value = true;
};

const openEditModal = (row: RecordRow) => {
    editing.value = row;

    const defaults: Record<string, unknown> = {};
    for (const field of currentFields.value) {
        defaults[field.key] = row[field.key] ?? null;
    }

    editForm.defaults(defaults);
    editForm.reset();
    editForm.clearErrors();
    editModalOpen.value = true;
};

const submitCreate = () => {
    createForm.post(
        referenceDataRoutes.store({ resource: filterForm.resource }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                createModalOpen.value = false;
                resetCreateForm();
            },
        },
    );
};

const submitEdit = () => {
    if (!editing.value) {
        return;
    }

    editForm.patch(
        referenceDataRoutes.update({
            resource: filterForm.resource,
            record: editing.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                editModalOpen.value = false;
                editing.value = null;
            },
        },
    );
};

const openDeleteModal = (row: RecordRow) => {
    deleting.value = row;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(
        referenceDataRoutes.destroy({
            resource: filterForm.resource,
            record: deleting.value.id,
        }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteModalOpen.value = false;
                deleting.value = null;
            },
        },
    );
};

const displayValue = (row: RecordRow, key: string) => {
    const value = row[key];

    if (typeof value === 'boolean') {
        return value ? 'Yes' : 'No';
    }

    return value || '—';
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Reference Data',
                href: referenceDataRoutes.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Reference Data" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Reference Data"
                description="Manage core lookup values and operational master data."
            />

            <Button class="shrink-0" @click="openCreateModal">
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create record</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="grid gap-2">
                <Label for="resource">Resource</Label>
                <select
                    id="resource"
                    v-model="filterForm.resource"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="resourceOption in resources"
                        :key="resourceOption.key"
                        :value="resourceOption.key"
                    >
                        {{ resourceOption.label }}
                    </option>
                </select>
            </div>

            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Search current resource"
                />
            </div>

            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                    :disabled="!currentResource?.supports_status"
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
                        <th
                            v-for="field in currentFields"
                            :key="field.key"
                            class="px-4 py-3"
                        >
                            {{ field.label }}
                        </th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="record in records.data"
                        :key="record.id"
                        class="border-t"
                    >
                        <td
                            v-for="field in currentFields"
                            :key="`${record.id}-${field.key}`"
                            class="px-4 py-3"
                        >
                            {{ displayValue(record, field.key) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `edit-${record.id}`,
                                            label: 'Edit record',
                                            icon: Pencil,
                                            onSelect: () =>
                                                openEditModal(record),
                                        },
                                        {
                                            key: `delete-${record.id}`,
                                            label: 'Delete record',
                                            icon: Trash2,
                                            onSelect: () =>
                                                openDeleteModal(record),
                                            destructive: true,
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="records.data.length === 0">
                        <td
                            :colspan="currentFields.length + 1"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No records found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="records" />
    </div>

    <ModalForm
        v-model:open="createModalOpen"
        :dirty="createForm.isDirty"
        :processing="createForm.processing"
        title="Create record"
        description="Add a new reference data record."
        save-label="Save"
        @save="submitCreate"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div
                v-for="field in currentFields"
                :key="`create-${field.key}`"
                class="grid gap-2"
                :class="
                    field.type === 'checkbox'
                        ? 'sm:col-span-1'
                        : 'sm:col-span-2'
                "
            >
                <template v-if="field.type === 'checkbox'">
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="createForm[field.key] as boolean"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        {{ field.label }}
                    </label>
                </template>

                <template v-else>
                    <Label :for="`create-${field.key}`">{{
                        field.label
                    }}</Label>
                    <Input
                        :id="`create-${field.key}`"
                        v-model="createForm[field.key] as string | number"
                        :type="field.type"
                    />
                </template>
                <InputError :message="createForm.errors[field.key]" />
            </div>
        </div>
    </ModalForm>

    <ModalForm
        v-model:open="editModalOpen"
        :dirty="editForm.isDirty"
        :processing="editForm.processing"
        title="Edit record"
        description="Update reference data record."
        save-label="Save"
        @save="submitEdit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div
                v-for="field in currentFields"
                :key="`edit-${field.key}`"
                class="grid gap-2"
                :class="
                    field.type === 'checkbox'
                        ? 'sm:col-span-1'
                        : 'sm:col-span-2'
                "
            >
                <template v-if="field.type === 'checkbox'">
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="editForm[field.key] as boolean"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        {{ field.label }}
                    </label>
                </template>

                <template v-else>
                    <Label :for="`edit-${field.key}`">{{ field.label }}</Label>
                    <Input
                        :id="`edit-${field.key}`"
                        v-model="editForm[field.key] as string | number"
                        :type="field.type"
                    />
                </template>
                <InputError :message="editForm.errors[field.key]" />
            </div>
        </div>
    </ModalForm>

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete record"
        description="Are you sure you want to delete this record?"
        confirm-label="Delete"
        confirm-variant="destructive"
        @confirm="confirmDelete"
    />
</template>
