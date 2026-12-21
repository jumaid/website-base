<script setup lang="ts">
import { computed } from 'vue';
import LiveSearchSelect from '@/components/forms/LiveSearchSelect.vue';
import MultiSelectChips from '@/components/forms/MultiSelectChips.vue';
import RichTextEditor from '@/components/forms/RichTextEditor.vue';
import InputError from '@/components/InputError.vue';
import MediaPickerField from '@/components/management/media/MediaPickerField.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    BuilderFieldDefinition,
    RecordOptions,
} from '@/lib/websiteBuilder';

/** One builder setting (any type except `list`), rendered from its registry definition. */
const props = defineProps<{
    field: BuilderFieldDefinition;
    id: string;
    options: RecordOptions;
    rtl?: boolean;
    error?: string;
    localeLabel?: string;
}>();

const model = defineModel<any>();

const recordOptions = computed(() => {
    const source = {
        content_category: 'content_category',
        articles: 'article',
    }[props.field.type as string] as keyof RecordOptions | undefined;

    return source ? props.options[source] : [];
});

const ids = computed<number[]>({
    get: () => (Array.isArray(model.value) ? model.value.map(Number) : []),
    set: (value) => {
        model.value = value;
    },
});
</script>

<template>
    <div class="grid gap-1.5">
        <label
            v-if="field.type === 'boolean'"
            :for="id"
            class="flex items-center gap-2 text-sm"
        >
            <input :id="id" v-model="model" type="checkbox" class="size-4" />
            {{ field.label }}
        </label>

        <template v-else>
            <Label :for="id" class="text-xs">
                {{ field.label }}
                <span
                    v-if="localeLabel"
                    class="font-normal text-muted-foreground"
                    >({{ localeLabel }})</span
                >
            </Label>

            <RichTextEditor
                v-if="field.type === 'richtext'"
                :id="id"
                v-model="model"
                :rtl="rtl"
                min-height-class="min-h-28"
            />

            <textarea
                v-else-if="field.type === 'textarea'"
                :id="id"
                v-model="model"
                rows="3"
                :dir="rtl ? 'rtl' : undefined"
                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
            />

            <select
                v-else-if="field.type === 'select'"
                :id="id"
                v-model="model"
                class="h-9 w-full rounded-md border bg-background px-2 text-sm"
            >
                <option
                    v-for="option in field.options ?? []"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>

            <Input
                v-else-if="field.type === 'number'"
                :id="id"
                :model-value="model"
                type="number"
                :min="field.min"
                :max="field.max"
                @update:model-value="
                    model = $event === '' ? null : Number($event)
                "
            />

            <MediaPickerField
                v-else-if="field.type === 'image'"
                :id="id"
                v-model="model"
            />

            <LiveSearchSelect
                v-else-if="field.type === 'content_category'"
                :model-value="model ?? null"
                :options="recordOptions"
                placeholder="Choose…"
                clearable
                @update:model-value="
                    model = $event === null ? null : Number($event)
                "
            />

            <MultiSelectChips
                v-else-if="field.type === 'articles'"
                v-model="ids"
                :options="recordOptions"
            />

            <Input
                v-else
                :id="id"
                v-model="model"
                :type="field.type === 'video_url' ? 'url' : 'text'"
                :dir="rtl && field.type === 'text' ? 'rtl' : undefined"
                :placeholder="
                    field.type === 'link' ? '/blog or https://…' : undefined
                "
            />
        </template>

        <p v-if="field.help" class="text-xs text-muted-foreground">
            {{ field.help }}
        </p>
        <InputError :message="error" />
    </div>
</template>
