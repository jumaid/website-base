<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import SeoHead from '@/components/website/SeoHead.vue';
import { useStorefront } from '@/composables/useStorefront';
import { privatePageSeo } from '@/lib/storefront';

/** Unsubscribe page reached from the link in marketing emails (MKT-008). */
const props = defineProps<{
    subscriber: { email: string; subscribed: boolean };
    unsubscribe_url: string;
}>();

const { t } = useStorefront();

const form = useForm({});

const unsubscribe = () => {
    form.post(props.unsubscribe_url, { preserveScroll: true });
};
</script>

<template>
    <SeoHead :title="t('unsubscribe_title')" :seo="privatePageSeo" />

    <div class="mx-auto max-w-lg space-y-6 px-4 py-16 text-center">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ t('unsubscribe_title') }}
        </h1>

        <template v-if="subscriber.subscribed">
            <p class="text-muted-foreground">
                {{ t('unsubscribe_intro', { email: subscriber.email }) }}
            </p>
            <Button :disabled="form.processing" @click="unsubscribe">
                {{ t('unsubscribe_confirm') }}
            </Button>
        </template>

        <p
            v-else
            class="inline-flex items-center gap-2 text-muted-foreground"
            role="status"
        >
            <CheckCircle2 class="size-5 shrink-0" />
            {{ t('unsubscribed', { email: subscriber.email }) }}
        </p>
    </div>
</template>
