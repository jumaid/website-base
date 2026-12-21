<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    KeyRound,
    Pencil,
    Plus,
    Trash2,
    UserCheck,
    UserRound,
    UserX,
} from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import UserFormModal from '@/components/management/UserFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import userRoutes from '@/routes/management/users';

interface IUser {
    id: number;
    name: string;
    email: string;
    is_backend_user: boolean;
    is_active: boolean;
    roles: string[];
    created_at: string | null;
}

interface IPaginatedUsers {
    data: IUser[];
}

const props = defineProps<{
    users: IPaginatedUsers;
    roles: string[];
    filters: {
        search: string;
        role: string;
    };
}>();

const filterForm = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
});

const applyFilters = () => {
    router.get(
        userRoutes.index().url,
        {
            search: filterForm.search,
            role: filterForm.role,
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
const editingUser = ref<IUser | null>(null);
const deletingUser = ref<IUser | null>(null);

const openCreateModal = () => {
    createModalOpen.value = true;
};

const openEditModal = (user: IUser) => {
    editingUser.value = user;
    editModalOpen.value = true;
};

const promptDelete = (user: IUser) => {
    deletingUser.value = user;
    deleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deletingUser.value) {
        return;
    }

    router.delete(userRoutes.destroy({ user: deletingUser.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            deletingUser.value = null;
        },
    });
};

const toggleActivation = (id: number) => {
    router.patch(userRoutes.activation.toggle({ user: id }).url, undefined, {
        preserveScroll: true,
    });
};

const revokeSessions = (id: number) => {
    router.post(userRoutes.sessions.revoke({ user: id }).url, undefined, {
        preserveScroll: true,
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Users',
                href: userRoutes.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Users" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Users"
                description="Manage backend/public accounts and role assignments."
            />

            <Button class="shrink-0" @click="openCreateModal">
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create user</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Name or email"
                />
            </div>

            <div class="grid gap-2">
                <Label for="role">Role</Label>
                <select
                    id="role"
                    v-model="filterForm.role"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All roles</option>
                    <option v-for="role in roles" :key="role" :value="role">
                        {{ role }}
                    </option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="hidden px-4 py-3 md:table-cell">Email</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3">
                            <div class="font-medium">
                                <Link
                                    :href="userRoutes.show({ user: user.id })"
                                    class="text-primary hover:underline"
                                >
                                    {{ user.name }}
                                </Link>
                            </div>
                            <div
                                class="text-xs text-muted-foreground md:hidden"
                            >
                                {{ user.email }}
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{ user.email }}
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ user.roles.join(', ') || '—' }}
                        </td>
                        <td class="px-4 py-3">
                            {{ user.is_active ? 'Active' : 'Inactive' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `view-${user.id}`,
                                            label: 'View user',
                                            icon: UserRound,
                                            href: userRoutes.show({
                                                user: user.id,
                                            }),
                                        },
                                        {
                                            key: `edit-${user.id}`,
                                            label: 'Edit user',
                                            icon: Pencil,
                                            onSelect: () => openEditModal(user),
                                        },
                                        {
                                            key: `toggle-${user.id}`,
                                            label: user.is_active
                                                ? 'Deactivate user'
                                                : 'Activate user',
                                            icon: user.is_active
                                                ? UserX
                                                : UserCheck,
                                            onSelect: () =>
                                                toggleActivation(user.id),
                                        },
                                        {
                                            key: `sessions-${user.id}`,
                                            label: 'Revoke sessions',
                                            icon: KeyRound,
                                            onSelect: () =>
                                                revokeSessions(user.id),
                                        },
                                        {
                                            key: `delete-${user.id}`,
                                            label: 'Delete user',
                                            icon: Trash2,
                                            onSelect: () => promptDelete(user),
                                            destructive: true,
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>

                    <tr v-if="users.data.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No users found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <UserFormModal
        :open="createModalOpen"
        :roles="roles"
        @update:open="createModalOpen = $event"
    />

    <UserFormModal
        :open="editModalOpen"
        :user="editingUser"
        :roles="roles"
        @update:open="
            editModalOpen = $event;
            if (!$event) editingUser = null;
        "
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete user?"
        :description="`This will permanently delete ${deletingUser?.name ?? 'this user'}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
