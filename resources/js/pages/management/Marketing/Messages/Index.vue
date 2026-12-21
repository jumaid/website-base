<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import MarketingMessageFormModal from '@/components/management/marketing/MarketingMessageFormModal.vue';
import MarketingMessagesTable from '@/components/management/marketing/MarketingMessagesTable.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import marketingMessages from '@/routes/marketing-messages';
import type {
    MarketingMessageRow,
    MarketingPermissions,
    MessageFormOptions,
    Paginated,
} from '@/types';

const props = defineProps<
    {
        messages: Paginated<MarketingMessageRow>;
        filters: { search: string; status: string };
        permissions: MarketingPermissions;
    } & MessageFormOptions
>();

const messageOptions = computed<MessageFormOptions>(() => ({
    audience_options: props.audience_options,
    campaign_options: props.campaign_options,
}));

const filterForm = reactive({ ...props.filters });

useAutoApplyFilters(filterForm, () => {
    router.get(marketingMessages.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

const messageModalOpen = ref(false);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Messages', href: marketingMessages.index() }],
    },
});
</script>

<template>
    <Head title="Marketing messages" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Marketing messages"
                description="Promotional emails and push notifications, and who they reached."
            />
            <Button
                class="shrink-0"
                :disabled="!permissions.can_send"
                @click="messageModalOpen = true"
            >
                <Send class="size-4" />
                <span class="hidden sm:inline">Send message</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Subject or audience"
                />
            </div>
            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <select
                    id="status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">All</option>
                    <option value="queued">Queued</option>
                    <option value="sending">Sending</option>
                    <option value="sent">Sent</option>
                    <option value="failed">Failed</option>
                </select>
            </div>
        </div>

        <MarketingMessagesTable :messages="props.messages.data" show-campaign />

        <TablePagination :pagination="props.messages" />
    </div>

    <MarketingMessageFormModal
        v-model:open="messageModalOpen"
        :options="messageOptions"
    />
</template>
