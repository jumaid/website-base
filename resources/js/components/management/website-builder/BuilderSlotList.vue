<script setup lang="ts">
import { Eye, EyeOff, GripVertical, Lock } from '@lucide/vue';
import { computed } from 'vue';
import { VueDraggable } from 'vue-draggable-plus';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { LayoutSlot, TemplateDefinition } from '@/lib/websiteBuilder';

/**
 * Fixed template slots grouped by position. Slots can be reordered, moved between the positions they allow and hidden
 * (unless required); they cannot be added or deleted. Edits `slots` in place.
 */
const props = defineProps<{
    template: TemplateDefinition;
    slots: LayoutSlot[];
    selectedKey: string | null;
    disabled?: boolean;
}>();

const emit = defineEmits<{ select: [key: string] }>();

const definitionFor = (key: string) =>
    props.template.slots.find((slot) => slot.key === key);

const positions = computed(() => Object.entries(props.template.positions));

const slotsIn = (position: string) =>
    props.slots.filter((slot) => slot.position === position);

/** Rebuilds the ordered slot list after a drag; slots dropped into a position they don't allow snap back. */
const update = (position: string, value: LayoutSlot[]) => {
    const others = props.slots.filter(
        (slot) => slot.position !== position && !value.includes(slot),
    );
    const moved = value.map((slot) => {
        if (definitionFor(slot.key)?.positions.includes(position)) {
            slot.position = position;
        }

        return slot;
    });

    // eslint-disable-next-line vue/no-mutating-props
    props.slots.splice(0, props.slots.length, ...others, ...moved);
};
</script>

<template>
    <div class="space-y-3">
        <div
            v-for="[position, label] in positions"
            :key="position"
            class="space-y-1"
        >
            <p
                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ label }}
            </p>
            <VueDraggable
                :model-value="slotsIn(position)"
                handle=".slot-handle"
                :group="{ name: `slots-${template.key}` }"
                :animation="150"
                :disabled="disabled"
                class="grid min-h-8 gap-1 rounded-md border border-dashed p-1"
                @update:model-value="update(position, $event)"
            >
                <div
                    v-for="slot in slotsIn(position)"
                    :key="slot.key"
                    :class="
                        cn(
                            'group flex items-center gap-1 rounded-md border bg-background px-1.5 py-1 text-sm',
                            selectedKey === slot.key
                                ? 'border-primary bg-primary/5'
                                : 'hover:bg-muted/50',
                            !slot.visible && 'opacity-60',
                        )
                    "
                >
                    <GripVertical
                        class="slot-handle size-4 shrink-0 cursor-grab text-muted-foreground"
                    />
                    <button
                        type="button"
                        class="min-w-0 flex-1 truncate text-left font-medium"
                        @click="emit('select', slot.key)"
                    >
                        {{ definitionFor(slot.key)?.label ?? slot.key }}
                    </button>
                    <Lock
                        v-if="definitionFor(slot.key)?.required"
                        class="size-3.5 text-muted-foreground"
                        aria-label="Required"
                    />
                    <Button
                        v-else
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        :aria-label="slot.visible ? 'Hide' : 'Show'"
                        :disabled="disabled"
                        @click="slot.visible = !slot.visible"
                    >
                        <Eye v-if="slot.visible" class="size-4" />
                        <EyeOff v-else class="size-4" />
                    </Button>
                </div>
            </VueDraggable>
        </div>
    </div>
</template>
