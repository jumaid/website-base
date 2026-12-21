<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SeoHead from '@/components/website/SeoHead.vue';
import { useStorefront } from '@/composables/useStorefront';
import { privatePageSeo } from '@/lib/storefront';
import accountRoutes from '@/routes/website/account';

/** Storefront password reset (from the emailed link); on success Fortify returns to the storefront sign-in. */
const props = defineProps<{ token: string; email: string }>();

const { t, localizeUrl } = useStorefront();
</script>

<template>
    <SeoHead :title="t('reset_password')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-sm px-4 py-12 md:py-16">
        <h1 class="text-center text-2xl font-semibold tracking-tight">
            {{ t('choose_new_password') }}
        </h1>

        <Form
            v-slot="{ errors, processing }"
            :action="localizeUrl(accountRoutes.password.update().url)"
            method="post"
            :transform="(data) => ({ ...data, token: props.token })"
            :reset-on-success="['password', 'password_confirmation']"
            class="mt-8 grid gap-5"
        >
            <div class="grid gap-2">
                <Label for="email">{{ t('email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="props.email"
                    required
                    autocomplete="email"
                />
                <InputError :message="errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="password">{{ t('password') }}</Label>
                <Input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autofocus
                    autocomplete="new-password"
                />
                <InputError :message="errors.password" />
            </div>
            <div class="grid gap-2">
                <Label for="password_confirmation">{{
                    t('confirm_password')
                }}</Label>
                <Input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                />
                <InputError :message="errors.password_confirmation" />
            </div>
            <Button type="submit" class="w-full" :disabled="processing">{{
                t('reset_password')
            }}</Button>
        </Form>
    </div>
</template>
