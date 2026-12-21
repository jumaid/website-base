<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import roleRoutes from '@/routes/management/roles';

type RoleRow = {
    id: number;
    name: string;
    permissions: string[];
};

const props = defineProps<{
    open: boolean;
    role: RoleRow | null;
    permissions: string[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const form = useForm({
    permissions: [] as string[],
});

const resetForm = () => {
    form.defaults({
        permissions: props.role ? [...props.role.permissions] : [],
    });
    form.reset();
    form.clearErrors();
};

watch(
    () => props.open,
    (newVal) => {
        if (newVal) resetForm();
    },
);

const submit = () => {
    if (!props.role) return;

    form.put(roleRoutes.permissions.update({ role: props.role.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
            emit('saved');
        },
    });
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        title="Edit permissions"
        :description="`Update permissions for ${role?.name ?? 'selected role'}.`"
        save-label="Save"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label
                v-for="permission in permissions"
                :key="`perm-${permission}`"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="form.permissions"
                    type="checkbox"
                    :value="permission"
                    class="h-4 w-4"
                />
                {{ permission }}
            </label>
        </div>
        <InputError :message="form.errors.permissions" />
    </ModalForm>
</template>
