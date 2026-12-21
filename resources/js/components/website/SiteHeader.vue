<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Menu, User } from '@lucide/vue';
import { ref } from 'vue';
import SmartLink from '@/components/website/SmartLink.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useStorefront } from '@/composables/useStorefront';
import { cn } from '@/lib/utils';

const { shell, t, isRtl } = useStorefront();

const mobileOpen = ref(false);

const switchCurrency = (code: string) => {
    router.post(
        shell.value.urls.currency,
        { currency: code },
        { preserveScroll: true },
    );
};
</script>

<template>
    <header
        :class="
            cn(
                'z-30 border-b bg-background/95 backdrop-blur',
                shell.site.header_sticky && 'sticky top-0',
            )
        "
    >
        <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3">
            <Sheet v-model:open="mobileOpen">
                <SheetTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="md:hidden"
                        :aria-label="t('menu')"
                    >
                        <Menu class="size-5" />
                    </Button>
                </SheetTrigger>
                <SheetContent :side="isRtl ? 'right' : 'left'" class="w-72">
                    <SheetHeader>
                        <SheetTitle>{{ shell.site.name }}</SheetTitle>
                    </SheetHeader>
                    <nav class="grid gap-1 px-4">
                        <SmartLink
                            v-for="item in shell.navigation.header"
                            :key="item.url + item.label"
                            :href="item.url"
                            :new-tab="item.open_in_new_tab"
                            class="rounded-md px-2 py-2 hover:bg-accent"
                            @click="mobileOpen = false"
                        >
                            {{ item.label }}
                        </SmartLink>
                    </nav>
                </SheetContent>
            </Sheet>

            <Link
                :href="shell.urls.home"
                class="flex shrink-0 items-center gap-2 text-lg font-semibold tracking-tight"
            >
                <img
                    v-if="shell.site.logo_url"
                    :src="shell.site.logo_url"
                    :alt="shell.site.name"
                    class="h-8 w-auto"
                />
                <span v-else>{{ shell.site.name }}</span>
            </Link>

            <nav class="hidden flex-1 items-center gap-5 text-sm md:flex">
                <SmartLink
                    v-for="item in shell.navigation.header"
                    :key="item.url + item.label"
                    :href="item.url"
                    :new-tab="item.open_in_new_tab"
                    class="hover:underline"
                >
                    {{ item.label }}
                </SmartLink>
            </nav>

            <div class="ms-auto flex items-center gap-2 text-sm">
                <Link
                    :href="shell.urls.account"
                    class="rounded-md p-2 hover:bg-accent"
                    :aria-label="
                        shell.customer ? t('my_account') : t('sign_in')
                    "
                    :title="
                        shell.customer
                            ? t('signed_in_as', { name: shell.customer.name })
                            : t('sign_in')
                    "
                >
                    <User class="size-4" />
                </Link>

                <label class="sr-only" for="storefront-currency">{{
                    t('currency')
                }}</label>
                <select
                    v-if="shell.currencies.length > 1"
                    id="storefront-currency"
                    :value="shell.currency?.code"
                    class="rounded-md border bg-background px-2 py-1"
                    @change="
                        switchCurrency(
                            ($event.target as HTMLSelectElement).value,
                        )
                    "
                >
                    <option
                        v-for="currency in shell.currencies"
                        :key="currency.code"
                        :value="currency.code"
                    >
                        {{ currency.code }}
                    </option>
                </select>

                <nav
                    v-if="shell.alternates.length > 1"
                    class="flex items-center gap-1"
                    :aria-label="t('language')"
                >
                    <a
                        v-for="alternate in shell.alternates"
                        :key="alternate.code"
                        :href="alternate.url"
                        :hreflang="alternate.code"
                        :class="
                            cn(
                                'rounded-md border px-2 py-1 text-xs uppercase',
                                alternate.code === shell.locale.code &&
                                    'bg-foreground text-background',
                            )
                        "
                    >
                        {{ alternate.code }}
                    </a>
                </nav>
            </div>
        </div>
    </header>
</template>
