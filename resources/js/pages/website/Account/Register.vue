<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SeoHead from '@/components/website/SeoHead.vue';
import { useStorefront } from '@/composables/useStorefront';
import { privatePageSeo } from '@/lib/storefront';
import accountRoutes from '@/routes/website/account';

/** Storefront customer registration (OD-11); posts to the storefront's Fortify route, which creates a non-staff user. */
const { t, localizeUrl } = useStorefront();
</script>

<template>
    <SeoHead :title="t('register')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-sm px-4 py-12 md:py-16">
        <h1 class="text-center text-2xl font-semibold tracking-tight">
            {{ t('create_your_account') }}
        </h1>

        <Form
            v-slot="{ errors, processing }"
            :action="localizeUrl(accountRoutes.register.store().url)"
            method="post"
            :reset-on-success="['password', 'password_confirmation']"
            class="mt-8 grid gap-5"
        >
            <div class="grid gap-2">
                <Label for="name">{{ t('full_name') }}</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="email">{{ t('email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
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
            </div>
            <Button type="submit" class="w-full" :disabled="processing">{{
                t('register')
            }}</Button>
        </Form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            {{ t('have_account') }}
            <Link
                :href="localizeUrl(accountRoutes.login().url)"
                class="text-foreground underline"
                >{{ t('sign_in') }}</Link
            >
        </p>
    </div>
</template>
