<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useStorefront } from '@/composables/useStorefront';
import { cn } from '@/lib/utils';
import newsletter from '@/routes/website/newsletter';
import type { BuilderSection } from '@/types';

/** Newsletter signup (MKT-006): the address joins the email marketing list and can unsubscribe at any time. */
const props = defineProps<{ section: BuilderSection }>();
const settings = computed(() => props.section.settings);

const { t, localizeUrl, isPreview } = useStorefront();

const subscribed = ref(false);
const form = useForm({ email: '', name: '', website: '' });

const submit = () => {
    if (isPreview.value) {
        return;
    }

    form.post(localizeUrl(newsletter.subscribe().url), {
        preserveScroll: true,
        onSuccess: () => {
            subscribed.value = true;
            form.reset();
        },
    });
};
</script>

<template>
    <section class="mx-auto max-w-7xl px-4 py-12">
        <div
            :class="
                cn(
                    'rounded-lg px-6 py-12 text-center',
                    settings.style === 'primary' &&
                        'bg-primary text-primary-foreground',
                    settings.style === 'muted' && 'bg-muted',
                    settings.style === 'plain' && 'border',
                )
            "
        >
            <div class="mx-auto max-w-xl space-y-4">
                <h2
                    v-if="settings.heading"
                    class="text-2xl font-semibold tracking-tight md:text-3xl"
                >
                    {{ settings.heading }}
                </h2>
                <p v-if="settings.text" class="opacity-90">
                    {{ settings.text }}
                </p>

                <p
                    v-if="subscribed"
                    class="inline-flex items-center gap-2 text-sm font-medium"
                    role="status"
                >
                    <CheckCircle2 class="size-4" />
                    {{ t('newsletter_thanks') }}
                </p>

                <form
                    v-else
                    class="flex flex-col gap-2 text-left sm:flex-row sm:items-start"
                    @submit.prevent="submit"
                >
                    <div v-if="settings.ask_name" class="grid flex-1 gap-1">
                        <Input
                            v-model="form.name"
                            :placeholder="t('newsletter_name')"
                            :aria-label="t('newsletter_name')"
                            autocomplete="name"
                            class="bg-background text-foreground"
                        />
                    </div>
                    <div class="grid flex-1 gap-1">
                        <Input
                            v-model="form.email"
                            type="email"
                            required
                            :placeholder="t('newsletter_email')"
                            :aria-label="t('newsletter_email')"
                            autocomplete="email"
                            class="bg-background text-foreground"
                        />
                        <InputError :message="form.errors.email" />
                    </div>
                    <input
                        v-model="form.website"
                        type="text"
                        name="website"
                        tabindex="-1"
                        autocomplete="off"
                        aria-hidden="true"
                        class="hidden"
                    />
                    <Button
                        type="submit"
                        :variant="
                            settings.style === 'primary'
                                ? 'secondary'
                                : 'default'
                        "
                        :disabled="form.processing"
                    >
                        {{ settings.button_label || t('newsletter_subscribe') }}
                    </Button>
                </form>

                <p class="text-xs opacity-75">
                    {{ t('newsletter_privacy') }}
                </p>
            </div>
        </div>
    </section>
</template>
