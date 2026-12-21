<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import TranslatableFieldsTabs from '@/components/forms/TranslatableFieldsTabs.vue';
import InputError from '@/components/InputError.vue';
import ModalForm from '@/components/modals/ModalForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    buildTranslationRows,
    defaultTranslationValue,
    languagesOrDefault,
} from '@/lib/translations';
import storefrontNavigation from '@/routes/storefront/navigation';
import type {
    CmsLanguage,
    NavigationItemRow,
    NavigationLinkType,
    NavigationMenu,
    SelectOption,
} from '@/types';

const LINKABLE_TYPES: NavigationLinkType[] = ['page', 'content_category'];

const props = defineProps<{
    open: boolean;
    item?: NavigationItemRow | null;
    menu: NavigationMenu;
    nextSortOrder: number;
    linkTypeOptions: Array<{ value: NavigationLinkType; label: string }>;
    linkableOptions: Partial<Record<NavigationLinkType, SelectOption[]>>;
    languages: CmsLanguage[];
    defaultLocale: string;
    autoTranslateEnabled: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const languages = computed(() => languagesOrDefault(props.languages));

const buildDefaults = () => ({
    menu: (props.item?.menu ?? props.menu) as NavigationMenu,
    label: props.item?.label ?? '',
    link_type: (props.item?.link_type ?? 'page') as NavigationLinkType,
    url: props.item?.url ?? '',
    linkable_id: props.item?.linkable_id ?? (null as number | string | null),
    sort_order: props.item?.sort_order ?? props.nextSortOrder,
    open_in_new_tab: props.item?.open_in_new_tab ?? false,
    is_active: props.item?.is_active ?? true,
    translations: buildTranslationRows(
        languages.value,
        props.defaultLocale,
        ['label'] as const,
        props.item?.translations ?? [],
        props.item ?? {},
    ),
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

watch(
    () => form.link_type,
    (type, previous) => {
        if (previous !== undefined && type !== previous) {
            form.linkable_id = null;
        }
    },
);

const needsLinkable = computed(() => LINKABLE_TYPES.includes(form.link_type));
const linkableChoices = computed(
    () => props.linkableOptions[form.link_type] ?? [],
);

const submit = () => {
    form.label = defaultTranslationValue(
        form.translations,
        props.defaultLocale,
        'label',
    );

    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.item) {
        form.patch(
            storefrontNavigation.update({ navigationItem: props.item.id }).url,
            options,
        );

        return;
    }

    form.post(storefrontNavigation.store().url, options);
};
</script>

<template>
    <ModalForm
        :open="open"
        :dirty="form.isDirty"
        :processing="form.processing"
        :title="item ? 'Edit menu item' : 'Add menu item'"
        description="Links shown in the website header or footer."
        save-label="Save"
        max-width-class="sm:max-w-2xl"
        @update:open="$emit('update:open', $event)"
        @save="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="nav-menu">Menu</Label>
                <select
                    id="nav-menu"
                    v-model="form.menu"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="header">Header</option>
                    <option value="footer">Footer</option>
                </select>
                <InputError :message="form.errors.menu" />
            </div>

            <div class="grid gap-2">
                <Label for="nav-link-type">Links to</Label>
                <select
                    id="nav-link-type"
                    v-model="form.link_type"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="option in linkTypeOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="form.errors.link_type" />
            </div>

            <div v-if="needsLinkable" class="grid gap-2 sm:col-span-2">
                <Label>Target</Label>
                <LiveSearchSelect
                    v-model="form.linkable_id"
                    :options="linkableChoices"
                    placeholder="Choose…"
                />
                <InputError :message="form.errors.linkable_id" />
            </div>

            <div
                v-if="form.link_type === 'url'"
                class="grid gap-2 sm:col-span-2"
            >
                <Label for="nav-url">URL</Label>
                <Input
                    id="nav-url"
                    v-model="form.url"
                    placeholder="e.g. /pages/faq or a full web address"
                />
                <InputError :message="form.errors.url" />
            </div>

            <div class="grid gap-2">
                <Label for="nav-sort-order">Order</Label>
                <Input
                    id="nav-sort-order"
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                />
                <InputError :message="form.errors.sort_order" />
            </div>

            <div class="flex flex-col justify-end gap-2 pb-2 text-sm">
                <label class="flex items-center gap-2">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4"
                    />
                    Active
                </label>
                <label class="flex items-center gap-2">
                    <input
                        v-model="form.open_in_new_tab"
                        type="checkbox"
                        class="h-4 w-4"
                    />
                    Open in a new tab
                </label>
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label>Label</Label>
                <TranslatableFieldsTabs
                    id-prefix="nav"
                    :fields="[{ key: 'label', label: 'Label' }]"
                    :translations="form.translations"
                    :languages="languages"
                    :default-locale="defaultLocale"
                    :errors="form.errors"
                    :auto-translate-enabled="autoTranslateEnabled"
                />
            </div>
        </div>
    </ModalForm>
</template>
