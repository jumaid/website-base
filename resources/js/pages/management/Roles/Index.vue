<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import RolePermissionsFormModal from '@/components/management/RolePermissionsFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import roleRoutes from '@/routes/management/roles';

type RoleRow = {
    id: number;
    name: string;
    permissions: string[];
    permissions_count: number;
};

type PaginatedRoles = {
    data: RoleRow[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    roles: PaginatedRoles;
    permissions: string[];
    filters: {
        search: string;
    };
}>();

const filterForm = reactive({
    search: props.filters.search ?? '',
});

const applyFilters = () => {
    router.get(
        roleRoutes.index().url,
        {
            search: filterForm.search,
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
const editingRole = ref<RoleRow | null>(null);
const deletingRole = ref<RoleRow | null>(null);

const createRoleForm = useForm({
    name: '',
});

const openCreateModal = () => {
    createRoleForm.defaults({ name: '' });
    createRoleForm.reset();
    createRoleForm.clearErrors();
    createModalOpen.value = true;
};

const openEditModal = (role: RoleRow) => {
    editingRole.value = role;
    editModalOpen.value = true;
};

const openDeleteModal = (role: RoleRow) => {
    deletingRole.value = role;
    deleteModalOpen.value = true;
};

const submitCreate = () => {
    createRoleForm.post(roleRoutes.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            createModalOpen.value = false;
            createRoleForm.reset();
        },
    });
};

const confirmDelete = () => {
    if (!deletingRole.value) {
        return;
    }

    router.delete(roleRoutes.destroy({ role: deletingRole.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            deletingRole.value = null;
        },
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Roles & permissions', href: roleRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Roles & permissions" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Roles & permissions"
                description="Manage role permission sets for access control."
            />

            <Button class="shrink-0" @click="openCreateModal">
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create role</span>
            </Button>
        </div>

        <div class="grid gap-2">
            <Label for="search">Search</Label>
            <Input
                id="search"
                v-model="filterForm.search"
                placeholder="Role name"
            />
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Role</th>
                        <th class="hidden px-4 py-3 sm:table-cell">
                            Permissions
                        </th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="role in roles.data"
                        :key="role.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 font-medium">
                            <Link
                                :href="roleRoutes.show({ role: role.id })"
                                class="text-primary hover:underline"
                            >
                                {{ role.name }}
                            </Link>
                        </td>
                        <td class="hidden px-4 py-3 sm:table-cell">
                            {{ role.permissions_count }} assigned
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `view-${role.id}`,
                                            label: 'View role',
                                            icon: Eye,
                                            href: roleRoutes.show({
                                                role: role.id,
                                            }),
                                        },
                                        {
                                            key: `edit-${role.id}`,
                                            label: 'Edit permissions',
                                            icon: Pencil,
                                            onSelect: () => openEditModal(role),
                                        },
                                        {
                                            key: `delete-${role.id}`,
                                            label: 'Delete role',
                                            icon: Trash2,
                                            onSelect: () =>
                                                openDeleteModal(role),
                                            destructive: true,
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="roles.data.length === 0">
                        <td
                            colspan="3"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No roles found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="roles" />
    </div>

    <ModalForm
        v-model:open="createModalOpen"
        :dirty="createRoleForm.isDirty"
        :processing="createRoleForm.processing"
        title="Create role"
        description="Create a new management role."
        save-label="Save"
        @save="submitCreate"
    >
        <div class="grid gap-2">
            <Label for="create-role-name">Role name</Label>
            <Input id="create-role-name" v-model="createRoleForm.name" />
            <InputError :message="createRoleForm.errors.name" />
        </div>
    </ModalForm>

    <RolePermissionsFormModal
        :open="editModalOpen"
        :role="editingRole"
        :permissions="permissions"
        @update:open="
            editModalOpen = $event;
            if (!$event) editingRole = null;
        "
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete role?"
        :description="`This will permanently delete ${deletingRole?.name ?? 'this role'}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
