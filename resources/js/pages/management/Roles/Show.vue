<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import RolePermissionsFormModal from '@/components/management/RolePermissionsFormModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import roleRoutes from '@/routes/management/roles';

const props = defineProps<{
    role: {
        id: number;
        name: string;
        permissions: string[];
    };
    permissions: string[];
}>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);

const openEditModal = () => {
    editModalOpen.value = true;
};

const confirmDelete = () => {
    router.delete(roleRoutes.destroy({ role: props.role.id }).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

const pageActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit permissions',
        icon: Pencil,
        onSelect: openEditModal,
    },
    {
        key: 'delete',
        label: 'Delete role',
        icon: Trash2,
        onSelect: () => {
            deleteModalOpen.value = true;
        },
        destructive: true,
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Roles & permissions', href: roleRoutes.index() },
            { title: 'Details', href: roleRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Role details" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="Role details"
            description="Review this role and its permissions."
            :back-href="roleRoutes.index()"
            :actions="pageActions"
        />

        <div class="space-y-4 rounded-md border p-4">
            <div>
                <p class="text-xs text-muted-foreground">Name</p>
                <p class="font-medium">{{ role.name }}</p>
            </div>

            <div>
                <p class="text-xs text-muted-foreground">Permissions</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <div
                        v-for="permission in role.permissions"
                        :key="permission"
                        class="rounded-md border px-3 py-2 text-sm"
                    >
                        {{ permission }}
                    </div>
                    <p
                        v-if="role.permissions.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No permissions assigned.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <RolePermissionsFormModal
        :open="editModalOpen"
        :role="props.role"
        :permissions="props.permissions"
        @update:open="editModalOpen = $event"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete role?"
        :description="`This will permanently delete ${props.role.name}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
