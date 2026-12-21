<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { Languages } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import cms from '@/routes/cms';

type TranslatableFields = Record<string, string | null>;

const props = defineProps<{
    sourceLocale: string;
    targetLocale: string;
    /** Returns the source-language values to translate, keyed by field name. */
    sourceFields: () => TranslatableFields;
}>();

const emit = defineEmits<{
    translated: [fields: TranslatableFields];
}>();

const http = useHttp<
    {
        source_locale: string;
        target_locale: string;
        fields: TranslatableFields;
    },
    { fields: TranslatableFields }
>({
    source_locale: '',
    target_locale: '',
    fields: {},
});

const errorMessage = ref('');

const translate = async () => {
    errorMessage.value = '';
    http.source_locale = props.sourceLocale;
    http.target_locale = props.targetLocale;
    http.fields = props.sourceFields();

    if (Object.values(http.fields).every((value) => !value?.trim())) {
        errorMessage.value = `Fill in the ${props.sourceLocale} fields first.`;

        return;
    }

    try {
        const response = await http.post(cms.translate().url);
        emit('translated', response.fields);
    } catch {
        const firstError = Object.values(http.errors)[0];
        errorMessage.value =
            (Array.isArray(firstError) ? firstError[0] : firstError) ||
            'Auto-translate failed. Check the Google Translate settings.';
    }
};
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <Button
            type="button"
            size="sm"
            variant="outline"
            :disabled="http.processing"
            @click="translate"
        >
            <Languages class="size-4" />
            {{
                http.processing
                    ? 'Translating…'
                    : `Auto-translate from ${sourceLocale}`
            }}
        </Button>
        <span class="text-xs text-muted-foreground">
            Review the suggested translation before saving.
        </span>
        <p v-if="errorMessage" class="w-full text-sm text-destructive">
            {{ errorMessage }}
        </p>
    </div>
</template>
