<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import NavigationItemFormModal from '@/components/management/cms/NavigationItemFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import storefrontNavigation from '@/routes/storefront/navigation';
import type {
    CmsFormProps,
    CmsPermissions,
    NavigationItemRow,
    NavigationLinkType,
    NavigationMenu,
    SelectOption,
} from '@/types';

const props = defineProps<
    CmsFormProps & {
        menus: Record<NavigationMenu, NavigationItemRow[]>;
        link_type_options: Array<{ value: NavigationLinkType; label: string }>;
        linkable_options: Partial<Record<NavigationLinkType, SelectOption[]>>;
        permissions: CmsPermissions;
    }
>();

const menuSections: Array<{ key: NavigationMenu; title: string }> = [
    { key: 'header', title: 'Header menu' },
    { key: 'footer', title: 'Footer menu' },
];

const formModalOpen = ref(false);
const activeMenu = ref<NavigationMenu>('header');
const editing = ref<NavigationItemRow | null>(null);
const deleting = ref<NavigationItemRow | null>(null);

const nextSortOrder = (menu: NavigationMenu) =>
    Math.max(0, ...props.menus[menu].map((item) => item.sort_order)) + 10;

const openCreate = (menu: NavigationMenu) => {
    activeMenu.value = menu;
    editing.value = null;
    formModalOpen.value = true;
};

const openEdit = (item: NavigationItemRow) => {
    activeMenu.value = item.menu;
    editing.value = item;
    formModalOpen.value = true;
};

const target = (item: NavigationItemRow) =>
    item.link_type === 'url'
        ? item.url
        : (item.linkable_label ?? item.link_type_label);

const confirmDelete = () => {
    if (!deleting.value) {
        return;
    }

    router.delete(
        storefrontNavigation.destroy({ navigationItem: deleting.value.id }).url,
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
            { title: 'Navigation menus', href: storefrontNavigation.index() },
        ],
    },
});
</script>

<template>
    <Head title="Navigation menus" />

    <div class="space-y-6 p-4">
        <Heading
            title="Navigation menus"
            description="Links in the public website header and footer, shown in order."
        />

        <section
            v-for="section in menuSections"
            :key="section.key"
            class="space-y-3 rounded-md border p-4"
        >
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-sm font-semibold">{{ section.title }}</h2>
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="!permissions.can_create"
                    @click="openCreate(section.key)"
                >
                    <Plus class="size-4" />
                    Add link
                </Button>
            </div>

            <div class="overflow-x-auto rounded-md border">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="w-16 px-3 py-2">Order</th>
                            <th class="px-3 py-2">Label</th>
                            <th class="hidden px-3 py-2 md:table-cell">
                                Links to
                            </th>
                            <th class="hidden px-3 py-2 sm:table-cell">
                                Status
                            </th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in menus[section.key]"
                            :key="item.id"
                            class="border-t"
                        >
                            <td class="px-3 py-2 text-muted-foreground">
                                {{ item.sort_order }}
                            </td>
                            <td class="px-3 py-2 font-medium">
                                <span class="inline-flex items-center gap-1">
                                    {{ item.label }}
                                    <ExternalLink
                                        v-if="item.open_in_new_tab"
                                        class="size-3 text-muted-foreground"
                                        aria-label="Opens in a new tab"
                                    />
                                </span>
                            </td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                <span class="text-muted-foreground"
                                    >{{ item.link_type_label }}:</span
                                >
                                {{ target(item) }}
                            </td>
                            <td class="hidden px-3 py-2 sm:table-cell">
                                <Badge
                                    :variant="
                                        item.is_active ? 'secondary' : 'outline'
                                    "
                                >
                                    {{ item.is_active ? 'Active' : 'Hidden' }}
                                </Badge>
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-8 min-w-8 px-2"
                                        aria-label="Edit menu item"
                                        :disabled="!permissions.can_update"
                                        @click="openEdit(item)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-8 min-w-8 px-2"
                                        aria-label="Delete menu item"
                                        :disabled="!permissions.can_delete"
                                        @click="deleting = item"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="menus[section.key].length === 0">
                            <td
                                colspan="5"
                                class="px-3 py-6 text-center text-muted-foreground"
                            >
                                No links yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <NavigationItemFormModal
        v-model:open="formModalOpen"
        :item="editing"
        :menu="activeMenu"
        :next-sort-order="nextSortOrder(activeMenu)"
        :link-type-options="link_type_options"
        :linkable-options="linkable_options"
        :languages="languages"
        :default-locale="default_locale"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <ConfirmationModal
        :open="deleting !== null"
        title="Delete menu item"
        :description="`Remove “${deleting?.label ?? ''}” from the ${deleting?.menu ?? ''} menu?`"
        confirm-label="Delete"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="(open: boolean) => !open && (deleting = null)"
        @confirm="confirmDelete"
    />
</template>
