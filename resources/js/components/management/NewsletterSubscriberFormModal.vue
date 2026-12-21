<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import newsletterSubscribers from '@/routes/newsletter-subscribers';
import type { NewsletterSubscriberRow, SelectOption } from '@/types';

/** Add an address to the email marketing list or change its name, language and status (MKT-006). */
const props = defineProps<{
    open: boolean;
    subscriber?: NewsletterSubscriberRow | null;
    statusOptions: SelectOption[];
    languageOptions: SelectOption[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const buildDefaults = () => ({
    email: props.subscriber?.email ?? '',
    name: props.subscriber?.name ?? '',
    locale: props.subscriber?.locale ?? '',
    status: props.subscriber?.status ?? 'subscribed',
});

const form = useForm(buildDefaults());

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.defaults(buildDefaults());
            form.reset();
            form.clearErrors();
        }
    },
);

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.subscriber) {
        form.transform(({ email: _email, ...data }) => ({
            ...data,
            locale: data.locale || null,
        })).patch(
            newsletterSubscribers.update({
                newsletterSubscriber: props.subscriber.id,
            }).url,
            options,
        );

        return;
    }

    form.transform((data) => ({ ...data, locale: data.locale || null })).post(
        newsletterSubscribers.store().url,
        options,
    );
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="subscriber ? 'Edit subscriber' : 'Add subscriber'"
        description="Only add people who asked to receive news and offers. Unsubscribing also records the opt-out on matching customers."
        save-label="Save"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="subscriber-email">Email</Label>
                <Input
                    id="subscriber-email"
                    v-model="form.email"
                    type="email"
                    :disabled="Boolean(subscriber)"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="subscriber-name">Name</Label>
                <Input id="subscriber-name" v-model="form.name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="subscriber-locale">Language</Label>
                <select
                    id="subscriber-locale"
                    v-model="form.locale"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Default</option>
                    <option
                        v-for="option in languageOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="form.errors.locale" />
            </div>

            <div class="grid gap-2">
                <Label for="subscriber-status">Status</Label>
                <select
                    id="subscriber-status"
                    v-model="form.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="option in statusOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="form.errors.status" />
            </div>
        </div>
    </ModalForm>
</template>
