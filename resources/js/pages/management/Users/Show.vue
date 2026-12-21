<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { KeyRound, Pencil, Trash2, UserCheck, UserX } from '@lucide/vue';
import { computed, ref } from 'vue';
import UserFormModal from '@/components/management/UserFormModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import userRoutes from '@/routes/management/users';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        is_backend_user: boolean;
        is_active: boolean;
        roles: string[];
        created_at: string | null;
        updated_at: string | null;
    };
    roles: string[];
}>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);

const openEditModal = () => {
    editModalOpen.value = true;
};

const confirmDelete = () => {
    router.delete(userRoutes.destroy({ user: props.user.id }).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

const toggleActivation = () => {
    router.patch(
        userRoutes.activation.toggle({ user: props.user.id }).url,
        undefined,
        {
            preserveScroll: true,
        },
    );
};

const revokeSessions = () => {
    router.post(
        userRoutes.sessions.revoke({ user: props.user.id }).url,
        undefined,
        {
            preserveScroll: true,
        },
    );
};

const pageActions = computed(() => [
    { key: 'edit', label: 'Edit user', icon: Pencil, onSelect: openEditModal },
    {
        key: 'toggle',
        label: props.user.is_active ? 'Deactivate user' : 'Activate user',
        icon: props.user.is_active ? UserX : UserCheck,
        onSelect: toggleActivation,
    },
    {
        key: 'sessions',
        label: 'Revoke sessions',
        icon: KeyRound,
        onSelect: revokeSessions,
    },
    {
        key: 'delete',
        label: 'Delete user',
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
            { title: 'Users', href: userRoutes.index() },
            { title: 'Details', href: userRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="User details" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="User details"
            description="Detailed account information."
            :back-href="userRoutes.index()"
            :actions="pageActions"
        />

        <div class="rounded-md border">
            <dl class="grid gap-0 sm:grid-cols-2">
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Name</dt>
                    <dd class="font-medium">{{ user.name }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Email</dt>
                    <dd class="font-medium">{{ user.email }}</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Type</dt>
                    <dd class="font-medium">
                        {{ user.is_backend_user ? 'Backend' : 'Public' }}
                    </dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Status</dt>
                    <dd class="font-medium">
                        {{ user.is_active ? 'Active' : 'Inactive' }}
                    </dd>
                </div>
                <div class="border-b p-4 sm:col-span-2">
                    <dt class="text-xs text-muted-foreground">Roles</dt>
                    <dd class="font-medium">
                        {{ user.roles.join(', ') || '—' }}
                    </dd>
                </div>
                <div class="p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Created at</dt>
                    <dd class="font-medium">{{ user.created_at ?? '—' }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-muted-foreground">Updated at</dt>
                    <dd class="font-medium">{{ user.updated_at ?? '—' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <UserFormModal
        :open="editModalOpen"
        :user="props.user"
        :roles="props.roles"
        @update:open="editModalOpen = $event"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete user?"
        :description="`This will permanently delete ${props.user.name}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
