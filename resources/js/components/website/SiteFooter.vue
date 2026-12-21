<script setup lang="ts">
import { useStorefront } from '@/composables/useStorefront';
import SmartLink from '@/components/website/SmartLink.vue';

const { shell, t } = useStorefront();

const socialLabels: Record<string, string> = {
    instagram: 'Instagram',
    facebook: 'Facebook',
    tiktok: 'TikTok',
};
</script>

<template>
    <footer class="mt-16 border-t bg-muted/30">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-3">
            <div class="space-y-2">
                <p class="font-semibold">{{ shell.site.name }}</p>
                <p
                    v-if="shell.footer.about"
                    class="text-sm whitespace-pre-line text-muted-foreground"
                >
                    {{ shell.footer.about }}
                </p>
            </div>

            <nav
                v-if="shell.navigation.footer.length"
                class="grid content-start gap-2 text-sm"
            >
                <SmartLink
                    v-for="item in shell.navigation.footer"
                    :key="item.url + item.label"
                    :href="item.url"
                    :new-tab="item.open_in_new_tab"
                    class="hover:underline"
                >
                    {{ item.label }}
                </SmartLink>
            </nav>

            <div class="space-y-2 text-sm">
                <p class="font-medium">{{ t('contact') }}</p>
                <a
                    v-if="shell.footer.contact_email"
                    :href="`mailto:${shell.footer.contact_email}`"
                    class="block hover:underline"
                    >{{ shell.footer.contact_email }}</a
                >
                <a
                    v-if="shell.footer.contact_phone"
                    :href="`tel:${shell.footer.contact_phone}`"
                    class="block hover:underline"
                    dir="ltr"
                    >{{ shell.footer.contact_phone }}</a
                >
                <a
                    v-if="shell.footer.whatsapp_number"
                    :href="`https://wa.me/${shell.footer.whatsapp_number.replace(/\D/g, '')}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block hover:underline"
                    >WhatsApp</a
                >
                <div
                    v-if="Object.keys(shell.footer.social).length"
                    class="flex flex-wrap gap-3 pt-2"
                >
                    <span class="sr-only">{{ t('follow_us') }}</span>
                    <a
                        v-for="(url, network) in shell.footer.social"
                        :key="network"
                        :href="url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hover:underline"
                        >{{ socialLabels[network] ?? network }}</a
                    >
                </div>
            </div>
        </div>
        <p class="border-t py-4 text-center text-xs text-muted-foreground">
            © {{ new Date().getFullYear() }} {{ shell.site.name }}
        </p>
    </footer>
</template>
