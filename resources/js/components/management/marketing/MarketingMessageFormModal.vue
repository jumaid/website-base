<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatNumber } from '@/lib/display';
import marketingMessages from '@/routes/marketing-messages';
import type { MessageFormOptions } from '@/types';

/**
 * Compose and send a promotional email/push (MKT-008). Used from the messages log, campaign pages (filed under the
 * campaign) and segment pages (audience preset).
 */
const props = defineProps<{
    open: boolean;
    options: MessageFormOptions;
    campaignId?: number | null;
    segmentId?: number | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const EVERYONE = 'everyone';

const buildDefaults = () => ({
    audience: (props.segmentId ?? EVERYONE) as number | string | null,
    marketing_campaign_id: (props.campaignId ?? null) as number | string | null,
    subject: '',
    body: '',
    link_url: '',
    channels: ['mail', 'push'] as Array<'mail' | 'push'>,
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

const audienceOptions = computed(() =>
    props.options.audience_options.map((option) => ({
        value: option.value ?? EVERYONE,
        label: `${option.label} (up to ${formatNumber(option.size)})`,
    })),
);

const toggleChannel = (channel: 'mail' | 'push', checked: boolean) => {
    form.channels = checked
        ? [...form.channels, channel]
        : form.channels.filter((value) => value !== channel);
};

const submit = () => {
    form.transform((data) => ({
        customer_segment_id:
            data.audience === EVERYONE || data.audience === null
                ? null
                : data.audience,
        marketing_campaign_id: data.marketing_campaign_id,
        subject: data.subject,
        body: data.body,
        link_url: data.link_url.trim() === '' ? null : data.link_url.trim(),
        channels: data.channels,
    })).post(marketingMessages.store().url, {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        title="Send message"
        description="Goes only to customers who allow marketing. Emails carry an unsubscribe link; account holders' own email and push choices are respected."
        save-label="Send"
        max-width-class="sm:max-w-2xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label>Audience</Label>
                    <LiveSearchSelect
                        v-model="form.audience"
                        :options="audienceOptions"
                    />
                    <InputError
                        :message="
                            (form.errors as Record<string, string | undefined>)
                                .customer_segment_id
                        "
                    />
                </div>

                <div class="grid gap-2">
                    <Label>Campaign</Label>
                    <LiveSearchSelect
                        v-model="form.marketing_campaign_id"
                        :options="options.campaign_options"
                        placeholder="Not part of a campaign"
                        clearable
                    />
                    <InputError :message="form.errors.marketing_campaign_id" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="message-subject">Subject / push title</Label>
                <Input
                    id="message-subject"
                    v-model="form.subject"
                    maxlength="150"
                    placeholder="New coral collection: 15% off this week"
                />
                <InputError :message="form.errors.subject" />
            </div>

            <div class="grid gap-2">
                <Label for="message-body">Message</Label>
                <textarea
                    id="message-body"
                    v-model="form.body"
                    rows="6"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    placeholder="Leave a blank line between paragraphs. Push notifications show the first 180 characters."
                />
                <InputError :message="form.errors.body" />
            </div>

            <div class="grid gap-2">
                <Label for="message-link">Link</Label>
                <Input
                    id="message-link"
                    v-model="form.link_url"
                    type="url"
                    placeholder="Optional, defaults to the shop home page"
                />
                <InputError :message="form.errors.link_url" />
            </div>

            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Send by</legend>
                <div class="flex gap-4">
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            class="h-4 w-4"
                            :checked="form.channels.includes('mail')"
                            @change="
                                toggleChannel(
                                    'mail',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        Email
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            class="h-4 w-4"
                            :checked="form.channels.includes('push')"
                            @change="
                                toggleChannel(
                                    'push',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        Push notification
                    </label>
                </div>
                <InputError :message="form.errors.channels" />
            </fieldset>
        </div>
    </ModalForm>
</template>
