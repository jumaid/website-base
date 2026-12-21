<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import users from '@/routes/management/users';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        is_backend_user: boolean;
        is_active: boolean;
        roles: string[];
    };
    roles: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Users', href: users.index() },
            { title: 'Edit', href: users.index() },
        ],
    },
});
</script>

<template>
    <Head title="Edit user" />

    <div class="space-y-6 p-4">
        <div class="flex items-center justify-between">
            <Heading
                title="Edit user"
                description="Update user profile, role assignment, and account status."
            />
            <Button as-child variant="outline">
                <Link :href="users.index()">Back</Link>
            </Button>
        </div>

        <Form
            :action="users.update({ user: props.user.id }).url"
            method="post"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <input type="hidden" name="_method" value="PATCH" />

            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="user.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    :default-value="user.email"
                    required
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">New password (optional)</Label>
                <Input id="password" name="password" type="password" />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirm new password</Label>
                <Input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="is_backend_user"
                        value="1"
                        :checked="user.is_backend_user"
                        class="h-4 w-4"
                    />
                    Backend user
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        :checked="user.is_active"
                        class="h-4 w-4"
                    />
                    Active
                </label>
            </div>

            <div class="grid gap-2">
                <Label>Roles</Label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="role in roles"
                        :key="role"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            name="roles[]"
                            :value="role"
                            :checked="user.roles.includes(role)"
                            class="h-4 w-4"
                        />
                        {{ role }}
                    </label>
                </div>
                <InputError :message="errors.roles" />
            </div>

            <Button :disabled="processing">Save changes</Button>
        </Form>
    </div>
</template>
