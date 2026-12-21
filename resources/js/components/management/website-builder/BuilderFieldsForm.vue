<script setup lang="ts">
import { GripVertical, Plus, Trash2 } from '@lucide/vue';
import { VueDraggable } from 'vue-draggable-plus';
import BuilderFieldInput from '@/components/management/website-builder/BuilderFieldInput.vue';
import { Button } from '@/components/ui/button';
import {
    cloneLayoutData,
    fieldVisible,
    newBuilderId,
} from '@/lib/websiteBuilder';
import type {
    BuilderFieldDefinition,
    RecordOptions,
} from '@/lib/websiteBuilder';
import type { CmsLanguage } from '@/types';

/**
 * Settings form for a section, slot or template, generated from field definitions. Plain values live in `values`;
 * translatable values (and translatable list-item values) in `translations[locale]`. Objects are edited in place.
 */
const props = defineProps<{
    idPrefix: string;
    fields: BuilderFieldDefinition[];
    values: Record<string, any>;
    translations?: Record<string, Record<string, any>> | null;
    locale: string;
    language?: CmsLanguage;
    options: RecordOptions;
    errors: Record<string, string>;
    /** Error path of this item, e.g. `layout.sections.2`. Plain values sit under `.settings`. */
    errorPath: string;
}>();

const translationFor = (): Record<string, any> => {
    /* eslint-disable vue/no-mutating-props */
    const translations = props.translations!;
    translations[props.locale] ??= {};

    return translations[props.locale];
    /* eslint-enable vue/no-mutating-props */
};

const getValue = (field: BuilderFieldDefinition) =>
    field.translatable
        ? (props.translations?.[props.locale]?.[field.key] ?? '')
        : props.values[field.key];

const setValue = (field: BuilderFieldDefinition, value: unknown) => {
    if (field.translatable) {
        translationFor()[field.key] = value;

        return;
    }

    // eslint-disable-next-line vue/no-mutating-props
    props.values[field.key] = value;
};

const listItems = (
    field: BuilderFieldDefinition,
): Array<Record<string, any>> => {
    if (!Array.isArray(props.values[field.key])) {
        // eslint-disable-next-line vue/no-mutating-props
        props.values[field.key] = [];
    }

    return props.values[field.key];
};

const addItem = (field: BuilderFieldDefinition) => {
    const item: Record<string, any> = { id: newBuilderId() };
    (field.fields ?? [])
        .filter((sub) => !sub.translatable)
        .forEach((sub) => {
            item[sub.key] = cloneLayoutData(sub.default);
        });
    listItems(field).push(item);
};

const removeItem = (field: BuilderFieldDefinition, index: number) => {
    const [removed] = listItems(field).splice(index, 1);

    Object.values(props.translations ?? {}).forEach((translation) => {
        delete translation[field.key]?.[removed.id];
    });
};

const itemValue = (
    field: BuilderFieldDefinition,
    item: Record<string, any>,
    sub: BuilderFieldDefinition,
) =>
    sub.translatable
        ? (props.translations?.[props.locale]?.[field.key]?.[item.id]?.[
              sub.key
          ] ?? '')
        : item[sub.key];

const setItemValue = (
    field: BuilderFieldDefinition,
    item: Record<string, any>,
    sub: BuilderFieldDefinition,
    value: unknown,
) => {
    if (!sub.translatable) {
        item[sub.key] = value;

        return;
    }

    const translation = translationFor();
    translation[field.key] ??= {};
    translation[field.key][item.id] ??= {};
    translation[field.key][item.id][sub.key] = value;
};

const errorPathFor = (field: BuilderFieldDefinition) =>
    field.translatable
        ? `${props.errorPath}.translations.${props.locale}.${field.key}`
        : `${props.errorPath}.settings.${field.key}`;
</script>

<template>
    <div class="grid gap-4">
        <template v-for="field in fields" :key="field.key">
            <template v-if="fieldVisible(field, values)">
                <div v-if="field.type === 'list'" class="grid gap-2">
                    <p class="text-xs font-medium">{{ field.label }}</p>
                    <VueDraggable
                        :model-value="listItems(field)"
                        handle=".list-handle"
                        :animation="150"
                        class="grid gap-2"
                        @update:model-value="values[field.key] = $event"
                    >
                        <div
                            v-for="(item, index) in listItems(field)"
                            :key="item.id"
                            class="rounded-md border p-2"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <GripVertical
                                    class="list-handle size-4 cursor-grab text-muted-foreground"
                                />
                                <span class="text-xs text-muted-foreground"
                                    >#{{ index + 1 }}</span
                                >
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="ghost"
                                    aria-label="Remove item"
                                    @click="removeItem(field, index)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                            <div class="grid gap-3">
                                <BuilderFieldInput
                                    v-for="sub in field.fields ?? []"
                                    :id="`${idPrefix}-${field.key}-${item.id}-${sub.key}`"
                                    :key="sub.key"
                                    :field="sub"
                                    :options="options"
                                    :rtl="sub.translatable && language?.is_rtl"
                                    :locale-label="
                                        sub.translatable ? locale : undefined
                                    "
                                    :model-value="itemValue(field, item, sub)"
                                    :error="
                                        errors[
                                            `${errorPath}.settings.${field.key}.${index}.${sub.key}`
                                        ]
                                    "
                                    @update:model-value="
                                        setItemValue(field, item, sub, $event)
                                    "
                                />
                            </div>
                        </div>
                    </VueDraggable>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="listItems(field).length >= (field.max ?? 20)"
                        @click="addItem(field)"
                    >
                        <Plus class="size-4" /> Add item
                    </Button>
                </div>

                <BuilderFieldInput
                    v-else
                    :id="`${idPrefix}-${field.key}`"
                    :field="field"
                    :options="options"
                    :rtl="field.translatable && language?.is_rtl"
                    :locale-label="field.translatable ? locale : undefined"
                    :model-value="getValue(field)"
                    :error="errors[errorPathFor(field)]"
                    @update:model-value="setValue(field, $event)"
                />
            </template>
        </template>
    </div>
</template>
