<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';

type Props = {
    title: string;
    description?: string;
    saveLabel?: string;
    closeLabel?: string;
    processing?: boolean;
    dirty?: boolean;
    maxWidthClass?: string;
};

const props = withDefaults(defineProps<Props>(), {
    description: '',
    saveLabel: 'Save',
    closeLabel: 'Close',
    processing: false,
    dirty: false,
    maxWidthClass: 'sm:max-w-2xl',
});

const isOpen = defineModel<boolean>('open', { default: false });
const showDiscardConfirmation = defineModel<boolean>(
    'showDiscardConfirmation',
    {
        default: false,
    },
);

const emit = defineEmits<{
    save: [];
}>();

const closeImmediately = () => {
    isOpen.value = false;
};

const requestClose = () => {
    if (props.processing) {
        return;
    }

    if (props.dirty) {
        showDiscardConfirmation.value = true;

        return;
    }

    closeImmediately();
};

const onOpenUpdate = (next: boolean) => {
    if (next) {
        isOpen.value = true;

        return;
    }

    requestClose();
};

const confirmDiscard = () => {
    showDiscardConfirmation.value = false;
    closeImmediately();
};
</script>

<template>
    <Dialog :open="isOpen" @update:open="onOpenUpdate">
        <DialogContent
            :class="[
                maxWidthClass,
                'max-h-[calc(100vh-2rem)] overflow-hidden p-0',
            ]"
            @pointer-down-outside.prevent
            @interact-outside.prevent
        >
            <DialogHeader class="px-6 pt-6">
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid max-h-[60vh] gap-4 overflow-y-auto px-6">
                <slot />
            </div>

            <DialogFooter class="gap-2 px-6 pb-6 sm:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    @click="requestClose"
                >
                    {{ closeLabel }}
                </Button>
                <Button
                    type="button"
                    :disabled="processing"
                    @click="emit('save')"
                >
                    {{ saveLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmationModal
        v-model:open="showDiscardConfirmation"
        title="Discard unsaved changes?"
        description="You have unsaved changes. Close this form anyway?"
        confirm-label="Discard"
        cancel-label="Keep editing"
        variant="destructive"
        @confirm="confirmDiscard"
    />
</template>
