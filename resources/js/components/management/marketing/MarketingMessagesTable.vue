<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import WorkflowStatusBadge from '@/components/management/WorkflowStatusBadge.vue';
import { formatDateTime, formatNumber } from '@/lib/display';
import customerSegments from '@/routes/customer-segments';
import marketingCampaigns from '@/routes/marketing-campaigns';
import marketingMessages from '@/routes/marketing-messages';
import type { MarketingMessageRow } from '@/types';

/** Promotional messages with audience, delivery counts and status. Used by the message log, campaign and segment pages. */
withDefaults(
    defineProps<{
        messages: MarketingMessageRow[];
        showCampaign?: boolean;
    }>(),
    { showCampaign: false },
);

const channelLabel = (message: MarketingMessageRow) =>
    message.channels
        .map((channel) => (channel === 'mail' ? 'Email' : 'Push'))
        .join(' + ');
</script>

<template>
    <div class="overflow-x-auto rounded-md border">
        <table class="w-full text-left text-sm">
            <thead class="bg-muted/50">
                <tr>
                    <th class="px-3 py-2">Message</th>
                    <th class="hidden px-3 py-2 md:table-cell">Audience</th>
                    <th
                        v-if="showCampaign"
                        class="hidden px-3 py-2 lg:table-cell"
                    >
                        Campaign
                    </th>
                    <th class="hidden px-3 py-2 text-right md:table-cell">
                        Reached
                    </th>
                    <th class="px-3 py-2">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="message in messages"
                    :key="message.id"
                    class="border-t"
                >
                    <td class="px-3 py-2 align-top">
                        <Link
                            :href="
                                marketingMessages.show({
                                    marketingMessage: message.id,
                                }).url
                            "
                            class="font-medium text-primary hover:underline"
                        >
                            {{ message.subject }}
                        </Link>
                        <p class="text-xs text-muted-foreground">
                            {{ channelLabel(message) }} ·
                            {{
                                formatDateTime(
                                    message.sent_at ?? message.created_at,
                                )
                            }}
                            <template v-if="message.sender_name">
                                · {{ message.sender_name }}</template
                            >
                        </p>
                    </td>
                    <td class="hidden px-3 py-2 align-top md:table-cell">
                        <Link
                            v-if="message.segment"
                            :href="
                                customerSegments.show({
                                    customerSegment: message.segment.id,
                                }).url
                            "
                            class="text-primary hover:underline"
                        >
                            {{ message.segment.name }}
                        </Link>
                        <span v-else>{{ message.audience_label }}</span>
                    </td>
                    <td
                        v-if="showCampaign"
                        class="hidden px-3 py-2 align-top lg:table-cell"
                    >
                        <Link
                            v-if="message.campaign"
                            :href="
                                marketingCampaigns.show({
                                    marketingCampaign: message.campaign.id,
                                }).url
                            "
                            class="text-primary hover:underline"
                        >
                            {{ message.campaign.name }}
                        </Link>
                        <span v-else>—</span>
                    </td>
                    <td
                        class="hidden px-3 py-2 text-right align-top md:table-cell"
                    >
                        {{ formatNumber(message.recipients_count) }}
                        <p class="text-xs text-muted-foreground">
                            {{ formatNumber(message.emails_count) }} email ·
                            {{ formatNumber(message.pushes_count) }} push
                        </p>
                    </td>
                    <td class="px-3 py-2 align-top">
                        <WorkflowStatusBadge
                            :label="message.status_label"
                            :tone="message.status_tone"
                        />
                    </td>
                </tr>
                <tr v-if="messages.length === 0">
                    <td
                        :colspan="showCampaign ? 5 : 4"
                        class="px-3 py-6 text-center text-muted-foreground"
                    >
                        No messages sent yet.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
