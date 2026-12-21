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

/** Storefront "forgot password": emails the customer a link to the storefront reset page. */
defineProps<{ status?: string | null }>();

const { t, localizeUrl } = useStorefront();
</script>

<template>
    <SeoHead :title="t('reset_password')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-sm px-4 py-12 md:py-16">
        <h1 class="text-center text-2xl font-semibold tracking-tight">
            {{ t('reset_password') }}
        </h1>
        <p class="mt-2 text-center text-sm text-muted-foreground">
            {{ t('reset_password_intro') }}
        </p>

        <p
            v-if="status"
            class="mt-4 text-center text-sm font-medium text-emerald-700"
        >
            {{ status }}
        </p>

        <Form
            v-slot="{ errors, processing }"
            :action="localizeUrl(accountRoutes.password.email().url)"
            method="post"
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
            <Button type="submit" class="w-full" :disabled="processing">{{
                t('send_reset_link')
            }}</Button>
        </Form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            <Link
                :href="localizeUrl(accountRoutes.login().url)"
                class="text-foreground underline"
                >{{ t('back_to_sign_in') }}</Link
            >
        </p>
    </div>
</template>
