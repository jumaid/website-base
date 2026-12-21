<script setup lang="ts">
import { Copy, Eye, EyeOff, GripVertical, Plus, Trash2 } from '@lucide/vue';
import { VueDraggable } from 'vue-draggable-plus';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import {
    duplicateSection,
    instantiateSection,
    sectionSummary,
} from '@/lib/websiteBuilder';
import type { BlockDefinition, LayoutSection } from '@/lib/websiteBuilder';

/** Reorderable list of free-form sections (page body, or a template's sections above/below). Edits `sections` in place. */
const props = defineProps<{
    title: string;
    sections: LayoutSection[];
    blocks: BlockDefinition[];
    blockTemplates: Record<string, LayoutSection>;
    selectedId: string | null;
    defaultLocale: string;
    disabled?: boolean;
    hasError?: (index: number) => boolean;
}>();

const emit = defineEmits<{
    select: [id: string];
    remove: [section: LayoutSection];
}>();

const labelFor = (type: string) =>
    props.blocks.find((block) => block.type === type)?.label ?? type;

/* eslint-disable vue/no-mutating-props */
const add = (type: string) => {
    const template = props.blockTemplates[type];

    if (!template) {
        return;
    }

    const section = instantiateSection(template);
    props.sections.push(section);
    emit('select', section.id);
};

const duplicate = (index: number) => {
    const copy = duplicateSection(props.sections[index]);
    props.sections.splice(index + 1, 0, copy);
    emit('select', copy.id);
};

const reorder = (value: LayoutSection[]) => {
    props.sections.splice(0, props.sections.length, ...value);
};
/* eslint-enable vue/no-mutating-props */
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <p
                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ title }}
            </p>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        :disabled="disabled"
                    >
                        <Plus class="size-4" /> Add
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    class="max-h-80 w-64 overflow-y-auto"
                >
                    <DropdownMenuItem
                        v-for="block in blocks"
                        :key="block.type"
                        class="flex-col items-start gap-0"
                        @select="add(block.type)"
                    >
                        <span class="font-medium">{{ block.label }}</span>
                        <span class="text-xs text-muted-foreground">{{
                            block.description
                        }}</span>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <VueDraggable
            :model-value="sections"
            handle=".section-handle"
            :animation="150"
            :disabled="disabled"
            class="grid gap-1"
            @update:model-value="reorder"
        >
            <div
                v-for="(section, index) in sections"
                :key="section.id"
                :class="
                    cn(
                        'group flex items-center gap-1 rounded-md border px-1.5 py-1 text-sm',
                        selectedId === section.id
                            ? 'border-primary bg-primary/5'
                            : 'hover:bg-muted/50',
                        section.visibility.hidden && 'opacity-60',
                        hasError?.(index) && 'border-destructive',
                    )
                "
            >
                <GripVertical
                    class="section-handle size-4 shrink-0 cursor-grab text-muted-foreground"
                />
                <button
                    type="button"
                    class="min-w-0 flex-1 truncate text-left"
                    @click="emit('select', section.id)"
                >
                    <span class="font-medium">{{
                        labelFor(section.type)
                    }}</span>
                    <span
                        v-if="sectionSummary(section, defaultLocale)"
                        class="text-muted-foreground"
                    >
                        · {{ sectionSummary(section, defaultLocale) }}
                    </span>
                </button>
                <div class="flex shrink-0 opacity-60 group-hover:opacity-100">
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        :aria-label="
                            section.visibility.hidden
                                ? 'Show section'
                                : 'Hide section'
                        "
                        :disabled="disabled"
                        @click="
                            section.visibility.hidden =
                                !section.visibility.hidden
                        "
                    >
                        <EyeOff
                            v-if="section.visibility.hidden"
                            class="size-4"
                        />
                        <Eye v-else class="size-4" />
                    </Button>
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        aria-label="Duplicate section"
                        :disabled="disabled"
                        @click="duplicate(index)"
                    >
                        <Copy class="size-4" />
                    </Button>
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        aria-label="Delete section"
                        :disabled="disabled"
                        @click="emit('remove', section)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </div>
        </VueDraggable>

        <p
            v-if="sections.length === 0"
            class="rounded-md border border-dashed p-3 text-center text-xs text-muted-foreground"
        >
            No sections yet.
        </p>
    </div>
</template>
