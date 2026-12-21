<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export type TranslationLanguageOption = {
    code: string;
    name: string;
    native_name: string;
    is_rtl?: boolean;
};

const props = defineProps<{
    languages: TranslationLanguageOption[];
    modelValue?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [locale: string];
}>();

const activeLocale = computed(() => {
    if (
        props.modelValue &&
        props.languages.some((language) => language.code === props.modelValue)
    ) {
        return props.modelValue;
    }

    return props.languages[0]?.code ?? '';
});

const selectLocale = (locale: string) => {
    emit('update:modelValue', locale);
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="language in languages"
                :key="language.code"
                type="button"
                size="sm"
                variant="outline"
                :class="cn(activeLocale === language.code && 'bg-muted')"
                @click="selectLocale(language.code)"
            >
                <span>{{ language.name }}</span>
                <span class="text-xs text-muted-foreground">
                    ({{ language.code }})
                </span>
            </Button>
        </div>

        <div
            v-for="language in languages"
            :key="`panel-${language.code}`"
            v-show="activeLocale === language.code"
            :dir="language.is_rtl ? 'rtl' : 'ltr'"
            class="space-y-4"
        >
            <slot :language="language" />
        </div>
    </div>
</template>
