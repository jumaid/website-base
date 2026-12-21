<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RotateCcw, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import failedJobs from '@/routes/failed-jobs';

type FailedJob = {
    uuid: string;
    name: string;
    queue: string;
    connection: string;
    error: string;
    failed_at: string;
};

const props = defineProps<{
    jobs: {
        data: FailedJob[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { search: string };
}>();

const filterForm = reactive({ search: props.filters.search ?? '' });

useAutoApplyFilters(filterForm, () => {
    router.get(failedJobs.index().url, filterForm, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const pending = ref<{ job: FailedJob; action: 'retry' | 'delete' } | null>(
    null,
);
const confirmOpen = ref(false);
const processing = ref(false);

const ask = (job: FailedJob, action: 'retry' | 'delete') => {
    pending.value = { job, action };
    confirmOpen.value = true;
};

const confirm = () => {
    if (!pending.value) {
        return;
    }

    const { job, action } = pending.value;
    const options = {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            confirmOpen.value = false;
            pending.value = null;
        },
    };

    processing.value = true;

    if (action === 'retry') {
        router.post(failedJobs.retry(job.uuid).url, {}, options);
    } else {
        router.delete(failedJobs.destroy(job.uuid).url, options);
    }
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Failed jobs', href: failedJobs.index() }],
    },
});
</script>

<template>
    <Head title="Failed jobs" />

    <div class="space-y-6 p-4">
        <Heading
            title="Failed jobs"
            description="Background jobs (emails, push notifications, …) that failed after all retries. Retry them once the cause is fixed."
        />

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Job name or error"
                />
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Job</th>
                        <th class="hidden px-4 py-3 md:table-cell">Error</th>
                        <th class="hidden px-4 py-3 sm:table-cell">Failed</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="job in jobs.data"
                        :key="job.uuid"
                        class="border-t align-top"
                    >
                        <td class="px-4 py-3">
                            <p class="font-medium break-all">{{ job.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ job.connection }} · {{ job.queue }}
                            </p>
                            <p class="text-xs text-destructive md:hidden">
                                {{ job.error }}
                            </p>
                        </td>
                        <td
                            class="hidden max-w-md px-4 py-3 text-xs text-destructive md:table-cell"
                        >
                            {{ job.error }}
                        </td>
                        <td
                            class="hidden px-4 py-3 whitespace-nowrap sm:table-cell"
                        >
                            {{ formatDateTime(job.failed_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: `retry-${job.uuid}`,
                                            label: 'Retry job',
                                            icon: RotateCcw,
                                            onSelect: () => ask(job, 'retry'),
                                        },
                                        {
                                            key: `delete-${job.uuid}`,
                                            label: 'Delete failed job',
                                            icon: Trash2,
                                            destructive: true,
                                            onSelect: () => ask(job, 'delete'),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="jobs.data.length === 0">
                        <td
                            colspan="4"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No failed jobs. Everything is running smoothly.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="jobs" />
    </div>

    <ConfirmationModal
        v-model:open="confirmOpen"
        :title="
            pending?.action === 'delete' ? 'Delete failed job' : 'Retry job'
        "
        :description="
            pending?.action === 'delete'
                ? 'The job is removed for good and will not run.'
                : 'The job is pushed back onto the queue and runs again.'
        "
        :confirm-label="pending?.action === 'delete' ? 'Delete' : 'Retry'"
        :variant="pending?.action === 'delete' ? 'destructive' : 'default'"
        :processing="processing"
        @confirm="confirm"
    />
</template>
