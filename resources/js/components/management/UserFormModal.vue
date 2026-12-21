<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import userRoutes from '@/routes/management/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    is_backend_user: boolean;
    is_active: boolean;
    roles: string[];
};

const props = defineProps<{
    open: boolean;
    user?: UserRow | null;
    roles: string[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const isEditMode = computed(() => Boolean(props.user));

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    is_backend_user: false,
    is_active: true,
    roles: [] as string[],
});

const resetForMode = () => {
    if (props.user) {
        form.defaults({
            name: props.user.name,
            email: props.user.email,
            password: '',
            password_confirmation: '',
            is_backend_user: props.user.is_backend_user,
            is_active: props.user.is_active,
            roles: [...props.user.roles],
        });
    } else {
        form.defaults({
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            is_backend_user: false,
            is_active: true,
            roles: [],
        });
    }
    form.reset();
    form.clearErrors();
};

watch(
    () => props.open,
    (newVal) => {
        if (newVal) resetForMode();
    },
);

const submit = () => {
    if (isEditMode.value && props.user) {
        form.patch(userRoutes.update({ user: props.user.id }).url, {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
                form.reset('password', 'password_confirmation');
            },
        });
    } else {
        form.post(userRoutes.store().url, {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
                form.reset();
            },
        });
    }
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="isEditMode ? 'Edit user' : 'Create user'"
        :description="
            isEditMode
                ? 'Update profile details, role assignment, and account status.'
                : 'Create backend or public accounts and assign roles.'
        "
        save-label="Save"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="usr-name">Name</Label>
                <Input id="usr-name" v-model="form.name" required />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="usr-email">Email</Label>
                <Input
                    id="usr-email"
                    v-model="form.email"
                    type="email"
                    required
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="usr-password">
                    {{ isEditMode ? 'New password (optional)' : 'Password' }}
                </Label>
                <Input
                    id="usr-password"
                    v-model="form.password"
                    type="password"
                    :required="!isEditMode"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="usr-password-confirm">
                    {{
                        isEditMode ? 'Confirm new password' : 'Confirm password'
                    }}
                </Label>
                <Input
                    id="usr-password-confirm"
                    v-model="form.password_confirmation"
                    type="password"
                    :required="!isEditMode"
                />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.is_backend_user"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Backend user
            </label>

            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4"
                />
                Active
            </label>

            <div class="grid gap-2 sm:col-span-2">
                <Label>Roles</Label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="role in roles"
                        :key="role"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            v-model="form.roles"
                            type="checkbox"
                            :value="role"
                            class="h-4 w-4"
                        />
                        {{ role }}
                    </label>
                </div>
                <InputError :message="form.errors.roles" />
            </div>
        </div>
    </ModalForm>
</template>
