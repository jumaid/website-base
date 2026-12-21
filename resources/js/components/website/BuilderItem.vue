<script setup lang="ts">
import { computed } from 'vue';
import { usePreviewSelection } from '@/composables/usePreviewBridge';
import { cn } from '@/lib/utils';

/**
 * Wraps a builder section or template slot. In the builder preview it is clickable (selects the item in the
 * editor) and outlined when selected; on the live site it renders only its content.
 */
const props = defineProps<{
    id: string;
    label?: string;
    visibility?: { desktop: boolean; mobile: boolean };
}>();

const { active, selectedId, select } = usePreviewSelection();

const isSelected = computed(
    () => active.value && selectedId.value === props.id,
);

const visibilityClass = computed(() => {
    const visibility = props.visibility;

    if (!visibility || (visibility.desktop && visibility.mobile)) {
        return '';
    }

    if (!visibility.desktop && !visibility.mobile) {
        return 'hidden';
    }

    return visibility.desktop ? 'hidden md:block' : 'md:hidden';
});
</script>

<template>
    <div
        :data-builder-id="id"
        :class="
            cn(
                visibilityClass,
                active &&
                    'relative cursor-pointer outline-offset-[-2px] hover:outline hover:outline-2 hover:outline-primary/40',
                isSelected && 'outline outline-2 outline-primary',
            )
        "
        @click.capture="
            active &&
            ($event.preventDefault(), $event.stopPropagation(), select(id))
        "
    >
        <span
            v-if="isSelected && label"
            class="pointer-events-none absolute top-0 left-0 z-20 rounded-br bg-primary px-2 py-0.5 text-xs text-primary-foreground"
        >
            {{ label }}
        </span>
        <slot />
    </div>
</template>
