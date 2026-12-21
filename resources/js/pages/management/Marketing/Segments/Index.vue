<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import CustomerSegmentFormModal from '@/components/management/marketing/CustomerSegmentFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatNumber } from '@/lib/display';
import customerSegments from '@/routes/customer-segments';
import type {
    CustomerSegmentRow,
    MarketingPermissions,
    Paginated,
} from '@/types';

const props = defineProps<{
    segments: Paginated<CustomerSegmentRow>;
    filters: { search: string };
    permissions: MarketingPermissions;
}>();

const filterForm = reactive({ ...props.filters });

useAutoApplyFilters(filterForm, () => {
    router.get(customerSegments.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

const formModalOpen = ref(false);
const editing = ref<CustomerSegmentRow | null>(null);
const deleting = ref<CustomerSegmentRow | null>(null);

const openCreate = () => {
    editing.value = null;
    formModalOpen.value = true;
};

const openEdit = (segment: CustomerSegmentRow) => {
    editing.value = segment;
    formModalOpen.value = true;
};

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(
        customerSegments.destroy({ customerSegment: deleting.value.id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleting.value = null;
            },
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Customer Segments', href: customerSegments.index() },
        ],
    },
});
</script>

<template>
    <Head title="Customer segments" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Customer segments"
                description="Groups of customers by order history and profile, always up to date."
            />
            <Button
                class="shrink-0"
                :disabled="!permissions.can_create"
                @click="openCreate"
            >
                <Plus class="size-4" />
                <span class="hidden sm:inline">Create segment</span>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Name or description"
                />
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Segment</th>
                        <th class="hidden px-4 py-3 md:table-cell">Rules</th>
                        <th class="px-4 py-3 text-right">Customers</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="segment in props.segments.data"
                        :key="segment.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 align-top">
                            <Link
                                :href="
                                    customerSegments.show({
                                        customerSegment: segment.id,
                                    }).url
                                "
                                class="font-medium text-primary hover:underline"
                            >
                                {{ segment.name }}
                            </Link>
                            <p
                                v-if="segment.description"
                                class="text-xs text-muted-foreground"
                            >
                                {{ segment.description }}
                            </p>
                        </td>
                        <td
                            class="hidden px-4 py-3 align-top text-muted-foreground md:table-cell"
                        >
                            {{ segment.rules_summary.join(' · ') }}
                        </td>
                        <td class="px-4 py-3 text-right align-top">
                            {{ formatNumber(segment.member_count) }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 min-w-9 px-2"
                                    aria-label="Edit segment"
                                    :disabled="!permissions.can_update"
                                    @click="openEdit(segment)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: 'view',
                                            label: 'View customers',
                                            icon: Eye,
                                            href: customerSegments.show({
                                                customerSegment: segment.id,
                                            }),
                                        },
                                        {
                                            key: 'delete',
                                            label: 'Delete',
                                            icon: Trash2,
                                            destructive: true,
                                            disabled: !permissions.can_delete,
                                            onSelect: () =>
                                                (deleting = segment),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.segments.data.length === 0">
                        <td
                            colspan="4"
                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No segments found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <TablePagination :pagination="props.segments" />
    </div>

    <CustomerSegmentFormModal v-model:open="formModalOpen" :segment="editing" />

    <ConfirmationModal
        :open="deleting !== null"
        title="Delete segment"
        :description="`Delete ${deleting?.name ?? 'this segment'}? Customers are not affected, and messages already sent keep their audience name.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="(open: boolean) => !open && (deleting = null)"
        @confirm="confirmDelete"
    />
</template>
