<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import SeoHead from '@/components/website/SeoHead.vue';
import { useStorefront } from '@/composables/useStorefront';
import { privatePageSeo } from '@/lib/storefront';
import accountRoutes from '@/routes/website/account';

defineProps<{
    customer: { name: string; email: string };
}>();

const { shell, t, localizeUrl } = useStorefront();

const signOut = () =>
    router.post(localizeUrl(accountRoutes.logout().url), {
        redirect_to: shell.value.urls.home,
    });
</script>

<template>
    <SeoHead :title="t('my_account')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-4xl space-y-8 px-4 py-8 md:py-12">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">
                    {{ t('my_account') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ customer.name }} · {{ customer.email }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" size="sm" as-child>
                    <Link
                        :href="localizeUrl(accountRoutes.notifications().url)"
                    >
                        <Bell class="size-4" />
                        {{ t('notifications') }}
                    </Link>
                </Button>
                <Button variant="outline" size="sm" @click="signOut">{{
                    t('sign_out')
                }}</Button>
            </div>
        </header>
    </div>
</template>
