import { useDebounceFn } from '@vueuse/core';
import { watch } from 'vue';

export function useAutoApplyFilters(
    source: object,
    callback: () => void,
    delay = 300,
) {
    const debouncedApply = useDebounceFn(callback, delay);

    watch(
        source,
        () => {
            void debouncedApply();
        },
        { deep: true },
    );
}
