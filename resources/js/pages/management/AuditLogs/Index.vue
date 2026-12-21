<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import auditLogs from '@/routes/management/audit-logs';
import userRoutes from '@/routes/management/users';

const props = defineProps<{
    logs: {
        data: Array<{
            id: number;
            action: string;
            entity_type: string;
            entity_id: number | null;
            actor: { id: number; name: string; email: string } | null;
            ip_address: string | null;
            created_at: string | null;
        }>;
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        action: string;
        entity_type: string;
        actor: string;
    };
}>();

const filterForm = reactive({
    action: props.filters.action ?? '',
    entity_type: props.filters.entity_type ?? '',
    actor: props.filters.actor ?? '',
});

const applyFilters = () => {
    router.get(
        auditLogs.index().url,
        {
            action: filterForm.action,
            entity_type: filterForm.entity_type,
            actor: filterForm.actor,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

useAutoApplyFilters(filterForm, applyFilters);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Audit logs', href: auditLogs.index() }],
    },
});
</script>

<template>
    <Head title="Audit logs" />

    <div class="space-y-6 p-4">
        <Heading
            title="Audit logs"
            description="Read-only, filterable list of sensitive actions."
        />

        <div class="grid gap-4 md:grid-cols-3">
            <div class="grid gap-2">
                <Label for="action">Action</Label>
                <Input
                    id="action"
                    v-model="filterForm.action"
                    placeholder="created / updated / deleted"
                />
            </div>
            <div class="grid gap-2">
                <Label for="entity_type">Entity type</Label>
                <Input
                    id="entity_type"
                    v-model="filterForm.entity_type"
                    placeholder="App\\Models\\User"
                />
            </div>
            <div class="grid gap-2">
                <Label for="actor">Actor</Label>
                <Input
                    id="actor"
                    v-model="filterForm.actor"
                    placeholder="Name or email"
                />
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Timestamp</th>
                        <th class="hidden px-4 py-3 md:table-cell">Actor</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Entity</th>
                        <th class="hidden px-4 py-3 lg:table-cell">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="log in logs.data" :key="log.id" class="border-t">
                        <td class="px-4 py-3">
                            {{ formatDateTime(log.created_at) }}
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <Link
                                v-if="log.actor"
                                :href="userRoutes.show({ user: log.actor.id })"
                                class="hover:underline"
                            >
                                {{ `${log.actor.name} (${log.actor.email})` }}
                            </Link>
                            <span v-else>System</span>
                        </td>
                        <td class="px-4 py-3">{{ log.action }}</td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ log.entity_type }}#{{ log.entity_id ?? '—' }}
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ log.ip_address ?? '—' }}
                        </td>
                    </tr>
                    <tr v-if="logs.data.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No audit records found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="logs" />
    </div>
</template>
