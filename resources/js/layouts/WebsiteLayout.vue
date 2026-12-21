<script setup lang="ts">
import { watchEffect } from 'vue';
import SiteFooter from '@/components/website/SiteFooter.vue';
import SiteHeader from '@/components/website/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import { useStorefront } from '@/composables/useStorefront';

/** Public storefront shell: announcement bar, header, footer; sets `lang`/`dir` for RTL languages. */
const { shell, t, isPreview } = useStorefront();

watchEffect(() => {
    if (typeof document === 'undefined' || !shell.value) {
        return;
    }

    document.documentElement.lang = shell.value.locale.code;
    document.documentElement.dir = shell.value.locale.is_rtl ? 'rtl' : 'ltr';
});
</script>

<template>
    <div
        v-if="shell"
        class="flex min-h-screen flex-col bg-background text-foreground"
        :dir="shell.locale.is_rtl ? 'rtl' : 'ltr'"
        :lang="shell.locale.code"
    >
        <div
            v-if="isPreview"
            class="bg-amber-100 px-4 py-1 text-center text-xs text-amber-900"
        >
            {{ t('preview_banner') }}
        </div>
        <div
            v-if="shell.announcement"
            class="bg-foreground px-4 py-2 text-center text-sm text-background"
        >
            {{ shell.announcement }}
        </div>

        <SiteHeader />

        <main class="flex-1">
            <slot />
        </main>

        <SiteFooter />
        <Toaster />
    </div>
</template>
