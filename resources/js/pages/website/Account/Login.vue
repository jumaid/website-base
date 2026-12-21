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

/**
 * Storefront sign-in for customers. Posts to the storefront's own Fortify
 * route, which returns to the account page; staff sign in at /management/login.
 */
defineProps<{ can_reset_password: boolean; status?: string | null }>();

const { t, localizeUrl } = useStorefront();
</script>

<template>
    <SeoHead :title="t('sign_in')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-sm px-4 py-12 md:py-16">
        <h1 class="text-center text-2xl font-semibold tracking-tight">
            {{ t('welcome_back') }}
        </h1>

        <p
            v-if="status"
            class="mt-4 text-center text-sm font-medium text-emerald-700"
        >
            {{ status }}
        </p>

        <Form
            v-slot="{ errors, processing }"
            :action="localizeUrl(accountRoutes.login.store().url)"
            method="post"
            :reset-on-success="['password']"
            class="mt-8 grid gap-5"
        >
            <div class="grid gap-2">
                <Label for="email">{{ t('email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    autocomplete="email"
                />
                <InputError :message="errors.email" />
            </div>
            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">{{ t('password') }}</Label>
                    <Link
                        v-if="can_reset_password"
                        :href="
                            localizeUrl(accountRoutes.password.request().url)
                        "
                        class="text-xs text-muted-foreground hover:underline"
                        >{{ t('forgot_password') }}</Link
                    >
                </div>
                <Input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                />
                <InputError :message="errors.password" />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" class="size-4" />
                {{ t('remember_me') }}
            </label>
            <Button type="submit" class="w-full" :disabled="processing">{{
                t('sign_in')
            }}</Button>
        </Form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            {{ t('no_account') }}
            <Link
                :href="localizeUrl(accountRoutes.register().url)"
                class="text-foreground underline"
                >{{ t('register') }}</Link
            >
        </p>
    </div>
</template>
