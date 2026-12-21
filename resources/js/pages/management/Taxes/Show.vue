<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import TaxCodeFormModal from '@/components/management/TaxCodeFormModal.vue';
import taxRoutes from '@/routes/taxes';

const props = defineProps<{
    taxCode: {
        id: number;
        code: string;
        name: string;
        sector: string;
        rate: string;
        effective_from: string | null;
        effective_to: string | null;
        is_inclusive: boolean;
        is_active: boolean;
        reference: string | null;
        created_at: string | null;
        updated_at: string | null;
    };
}>();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);

const openEditModal = () => {
    editModalOpen.value = true;
};
const confirmDelete = () => {
    router.delete(taxRoutes.destroy({ taxCode: props.taxCode.id }).url, {
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
    });
};

const pageActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit tax code',
        icon: Pencil,
        onSelect: openEditModal,
    },
    {
        key: 'delete',
        label: 'Delete tax code',
        icon: Trash2,
        onSelect: () => {
            deleteModalOpen.value = true;
        },
        destructive: true,
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Taxes', href: taxRoutes.index() },
            { title: 'Details', href: taxRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Tax code details" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            title="Tax code details"
            description="Detailed tax code information."
            :back-href="taxRoutes.index()"
            :actions="pageActions"
        />

        <div class="rounded-md border">
            <dl class="grid sm:grid-cols-2">
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Code</dt>
                    <dd class="font-medium">{{ taxCode.code }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Name</dt>
                    <dd class="font-medium">{{ taxCode.name }}</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Sector</dt>
                    <dd class="font-medium">{{ taxCode.sector }}</dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Rate</dt>
                    <dd class="font-medium">{{ taxCode.rate }}%</dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">
                        Effective from
                    </dt>
                    <dd class="font-medium">
                        {{ taxCode.effective_from ?? '—' }}
                    </dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Effective to</dt>
                    <dd class="font-medium">
                        {{ taxCode.effective_to ?? '—' }}
                    </dd>
                </div>
                <div class="border-b p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Inclusive</dt>
                    <dd class="font-medium">
                        {{ taxCode.is_inclusive ? 'Yes' : 'No' }}
                    </dd>
                </div>
                <div class="border-b p-4">
                    <dt class="text-xs text-muted-foreground">Status</dt>
                    <dd class="font-medium">
                        {{ taxCode.is_active ? 'Active' : 'Inactive' }}
                    </dd>
                </div>
                <div class="border-b p-4 sm:col-span-2">
                    <dt class="text-xs text-muted-foreground">Reference</dt>
                    <dd class="font-medium">{{ taxCode.reference ?? '—' }}</dd>
                </div>
                <div class="p-4 sm:border-r">
                    <dt class="text-xs text-muted-foreground">Created at</dt>
                    <dd class="font-medium">{{ taxCode.created_at ?? '—' }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-muted-foreground">Updated at</dt>
                    <dd class="font-medium">{{ taxCode.updated_at ?? '—' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <TaxCodeFormModal
        :open="editModalOpen"
        :tax-code="props.taxCode"
        @update:open="editModalOpen = $event"
    />

    <ConfirmationModal
        v-model:open="deleteModalOpen"
        title="Delete tax code?"
        :description="`This will permanently delete ${props.taxCode.code}.`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @confirm="confirmDelete"
    />
</template>
