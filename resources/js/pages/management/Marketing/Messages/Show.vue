<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import WorkflowStatusBadge from '@/components/management/WorkflowStatusBadge.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import TablePagination from '@/components/TablePagination.vue';
import { formatDateTime, formatNumber } from '@/lib/display';
import customerSegments from '@/routes/customer-segments';
import customers from '@/routes/customers';
import marketingCampaigns from '@/routes/marketing-campaigns';
import marketingMessages from '@/routes/marketing-messages';
import type { MarketingMessageRow, Paginated } from '@/types';

defineProps<{
    message: MarketingMessageRow;
    recipients: Paginated<{
        id: number;
        customer: { id: number; name: string } | null;
        email: string | null;
        emailed: boolean;
        pushed: boolean;
    }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Messages', href: marketingMessages.index() },
            { title: 'Message Details', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="message.subject" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            :title="message.subject"
            :description="`To ${message.audience_label}`"
            :back-href="marketingMessages.index()"
        />

        <section class="rounded-md border p-4">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <WorkflowStatusBadge
                            :label="message.status_label"
                            :tone="message.status_tone"
                        />
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Audience</dt>
                    <dd class="mt-1">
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
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Campaign</dt>
                    <dd class="mt-1">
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
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Sent</dt>
                    <dd class="mt-1">
                        {{
                            message.sent_at
                                ? formatDateTime(message.sent_at)
                                : 'Not yet'
                        }}
                        <span
                            v-if="message.sender_name"
                            class="text-muted-foreground"
                        >
                            by {{ message.sender_name }}</span
                        >
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Reached</dt>
                    <dd class="mt-1">
                        {{ formatNumber(message.recipients_count) }} ({{
                            formatNumber(message.emails_count)
                        }}
                        email, {{ formatNumber(message.pushes_count) }} push)
                    </dd>
                </div>
                <div v-if="message.link_url" class="sm:col-span-3">
                    <dt class="text-muted-foreground">Link</dt>
                    <dd class="mt-1 break-all">
                        <a
                            :href="message.link_url"
                            target="_blank"
                            rel="noopener"
                            class="text-primary hover:underline"
                            >{{ message.link_url }}</a
                        >
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-muted-foreground">Message</dt>
                    <dd class="mt-1 whitespace-pre-wrap">{{ message.body }}</dd>
                </div>
            </dl>
        </section>

        <section class="space-y-4 rounded-md border p-4">
            <Heading
                title="Recipients"
                variant="small"
                description="Everyone this message reached, and how."
            />
            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2">Recipient</th>
                            <th class="hidden px-3 py-2 md:table-cell">
                                Email
                            </th>
                            <th class="px-3 py-2">Channels</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="recipient in recipients.data"
                            :key="recipient.id"
                            class="border-t"
                        >
                            <td class="px-3 py-2">
                                <Link
                                    v-if="recipient.customer"
                                    :href="
                                        customers.show({
                                            customer: recipient.customer.id,
                                        }).url
                                    "
                                    class="text-primary hover:underline"
                                >
                                    {{ recipient.customer.name }}
                                </Link>
                                <span v-else>Newsletter subscriber</span>
                            </td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                {{ recipient.email ?? '—' }}
                            </td>
                            <td class="px-3 py-2">
                                {{
                                    [
                                        recipient.emailed ? 'Email' : null,
                                        recipient.pushed ? 'Push' : null,
                                    ]
                                        .filter(Boolean)
                                        .join(' + ')
                                }}
                            </td>
                        </tr>
                        <tr v-if="recipients.data.length === 0">
                            <td
                                colspan="3"
                                class="px-3 py-6 text-center text-muted-foreground"
                            >
                                {{
                                    message.status === 'sent'
                                        ? 'Nobody in the audience could be reached.'
                                        : 'Nobody reached yet.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <TablePagination :pagination="recipients" />
        </section>
    </div>
</template>
