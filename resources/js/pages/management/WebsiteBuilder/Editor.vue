<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarClock,
    ExternalLink,
    History,
    Monitor,
    Settings2,
    Smartphone,
    Tablet,
} from '@lucide/vue';
import { useDebounceFn, useEventListener } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import BuilderInspector from '@/components/management/website-builder/BuilderInspector.vue';
import BuilderSectionList from '@/components/management/website-builder/BuilderSectionList.vue';
import BuilderSlotList from '@/components/management/website-builder/BuilderSlotList.vue';
import StorefrontSettingsForm from '@/components/management/storefront/StorefrontSettingsForm.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import {
    BUILDER_MESSAGE_SOURCE,
    PREVIEW_MESSAGE_SOURCE,
} from '@/composables/usePreviewBridge';
import type {
    BuilderToPreviewMessage,
    PreviewToBuilderMessage,
} from '@/composables/usePreviewBridge';
import { formatDateTime } from '@/lib/display';
import { cn } from '@/lib/utils';
import { editableCopy, isTemplateLayout } from '@/lib/websiteBuilder';
import type {
    BlockDefinition,
    BuilderSelection,
    EditableLayout,
    LayoutSection,
    RecordOptions,
    SectionArea,
    TemplateDefinition,
    TemplateLayout,
} from '@/lib/websiteBuilder';
import cmsPages from '@/routes/cms/pages';
import websiteBuilder from '@/routes/website-builder';
import builderDraft from '@/routes/website-builder/draft';
import builderSchedule from '@/routes/website-builder/schedule';
import builderVersions from '@/routes/website-builder/versions';
import type { CmsFormProps, StorefrontSettingsState } from '@/types';

type BuilderVersion = {
    id: number;
    version_number: number;
    notes: string | null;
    actor: string | null;
    created_at: string | null;
};

const props = defineProps<
    CmsFormProps & {
        target: {
            type: 'page' | 'template';
            id: string;
            title: string;
            description: string;
            is_homepage: boolean;
            page_status: string | null;
            page_is_public: boolean;
            view_url: string | null;
            page_id: number | null;
        };
        layout: EditableLayout;
        publishing: {
            has_published: boolean;
            has_unpublished_changes: boolean;
            published_at: string | null;
            scheduled_at: string | null;
        };
        blocks: BlockDefinition[];
        block_templates: Record<string, LayoutSection>;
        template: TemplateDefinition | null;
        options: RecordOptions;
        versions: BuilderVersion[];
        preview: {
            samples: Array<{ value: string; label: string }>;
            default_sample: string | null;
        };
        global_settings: StorefrontSettingsState;
        permissions: {
            can_update: boolean;
            can_approve: boolean;
            can_manage_settings: boolean;
        };
    }
>();

const routeArgs = computed(() => ({
    targetType: props.target.type,
    target: props.target.id,
}));

/* ---------------------------------------------------------------- Layout state */

const layout = ref<EditableLayout>(editableCopy(props.layout));
const savedSnapshot = ref(JSON.stringify(layout.value));
const errors = ref<Record<string, string>>({});
const processing = ref(false);

watch(
    () => props.layout,
    (value) => {
        layout.value = editableCopy(value);
        savedSnapshot.value = JSON.stringify(layout.value);
    },
);

const isDirty = computed(
    () => JSON.stringify(layout.value) !== savedSnapshot.value,
);
const canEdit = computed(() => props.permissions.can_update);
const errorCount = computed(() => Object.keys(errors.value).length);

const templateLayout = computed(() =>
    isTemplateLayout(layout.value) ? (layout.value as TemplateLayout) : null,
);

/* ---------------------------------------------------------------- Selection */

const selection = ref<BuilderSelection>(null);

const findSection = (
    id: string,
): { area: SectionArea; index: number; section: LayoutSection } | null => {
    const areas: SectionArea[] = templateLayout.value
        ? ['sections_above', 'sections_below']
        : ['sections'];

    for (const area of areas) {
        const list = (layout.value as Record<string, any>)[
            area
        ] as LayoutSection[];
        const index = list.findIndex((section) => section.id === id);

        if (index !== -1) {
            return { area, index, section: list[index] };
        }
    }

    return null;
};

const selectedSection = computed(() =>
    selection.value?.kind === 'section'
        ? findSection(selection.value.id)
        : null,
);

const selectedSlot = computed(() => {
    if (selection.value?.kind !== 'slot' || !templateLayout.value) {
        return null;
    }

    const key = selection.value.key;
    const index = templateLayout.value.slots.findIndex(
        (slot) => slot.key === key,
    );

    return index === -1
        ? null
        : {
              index,
              slot: templateLayout.value.slots[index],
              definition: props.template?.slots.find(
                  (item) => item.key === key,
              ),
          };
});

const selectedSectionId = computed(
    () => selectedSection.value?.section.id ?? null,
);

const selectById = (id: string) => {
    const found = findSection(id);

    if (found) {
        selection.value = { kind: 'section', area: found.area, id };

        return;
    }

    if (templateLayout.value?.slots.some((slot) => slot.key === id)) {
        selection.value = { kind: 'slot', key: id };
    }
};

const blockFor = (type: string) =>
    props.blocks.find((block) => block.type === type);

const sectionHasError = (area: SectionArea) => (index: number) =>
    Object.keys(errors.value).some((key) =>
        key.startsWith(`layout.${area}.${index}.`),
    );

/* ---------------------------------------------------------------- Preview */

const locale = ref(props.default_locale);
const sample = ref(props.preview.default_sample ?? '');
const device = ref<'desktop' | 'tablet' | 'mobile'>('desktop');
const frame = ref<HTMLIFrameElement | null>(null);
const previewError = ref('');

const deviceWidths = {
    desktop: '100%',
    tablet: '820px',
    mobile: '390px',
} as const;

const previewUrl = computed(
    () =>
        websiteBuilder.preview(routeArgs.value, {
            query: {
                locale: locale.value,
                ...(sample.value ? { sample: sample.value } : {}),
            },
        }).url,
);

const postToPreview = (message: BuilderToPreviewMessage) => {
    frame.value?.contentWindow?.postMessage(
        JSON.parse(JSON.stringify(message)),
        window.location.origin,
    );
};

const pushLayout = useDebounceFn(() => {
    previewError.value = '';
    postToPreview({
        source: BUILDER_MESSAGE_SOURCE,
        type: 'layout',
        layout: layout.value,
    });
}, 350);

watch(layout, () => void pushLayout(), { deep: true });

watch(selectedSectionId, (id) =>
    postToPreview({ source: BUILDER_MESSAGE_SOURCE, type: 'select', id }),
);

useEventListener(
    window,
    'message',
    (event: MessageEvent<PreviewToBuilderMessage>) => {
        if (
            event.origin !== window.location.origin ||
            event.data?.source !== PREVIEW_MESSAGE_SOURCE
        ) {
            return;
        }

        if (event.data.type === 'ready') {
            if (isDirty.value) {
                void pushLayout();
            }

            postToPreview({
                source: BUILDER_MESSAGE_SOURCE,
                type: 'select',
                id: selectedSectionId.value,
            });
        } else if (event.data.type === 'select') {
            selectById(event.data.id);
        } else if (event.data.type === 'error') {
            previewError.value = event.data.message;
        }
    },
);

/* ---------------------------------------------------------------- Actions */

const visitOptions = (onSuccess?: () => void) => ({
    preserveScroll: true,
    preserveState: true,
    onStart: () => {
        processing.value = true;
    },
    onFinish: () => {
        processing.value = false;
    },
    onError: (bag: Record<string, string>) => {
        errors.value = bag;
    },
    onSuccess: () => {
        errors.value = {};
        onSuccess?.();
    },
});

const saveDraft = () =>
    router.put(
        builderDraft.save(routeArgs.value).url,
        { layout: layout.value },
        visitOptions(),
    );

const publishOpen = ref(false);
const publishNotes = ref('');

const publish = () =>
    router.post(
        websiteBuilder.publish(routeArgs.value).url,
        { layout: layout.value, notes: publishNotes.value || null },
        visitOptions(() => {
            publishOpen.value = false;
            publishNotes.value = '';
        }),
    );

const scheduleOpen = ref(false);
const publishAt = ref('');

const schedule = () =>
    router.post(
        websiteBuilder.schedule(routeArgs.value).url,
        { layout: layout.value, publish_at: publishAt.value },
        visitOptions(() => {
            scheduleOpen.value = false;
        }),
    );

const cancelSchedule = () =>
    router.delete(builderSchedule.cancel(routeArgs.value).url, visitOptions());

const discardOpen = ref(false);

const discard = () =>
    router.delete(
        builderDraft.discard(routeArgs.value).url,
        visitOptions(() => {
            discardOpen.value = false;
            selection.value = null;
        }),
    );

const versionsOpen = ref(false);
const restoring = ref<BuilderVersion | null>(null);
const restoreOpen = ref(false);

const restore = () => {
    if (!restoring.value) {
        return;
    }

    router.post(
        builderVersions.restore({
            ...routeArgs.value,
            version: restoring.value.id,
        }).url,
        {},
        visitOptions(() => {
            restoreOpen.value = false;
            versionsOpen.value = false;
            selection.value = null;
        }),
    );
};

const removing = ref<LayoutSection | null>(null);
const removeOpen = ref(false);

const confirmRemove = (section: LayoutSection) => {
    removing.value = section;
    removeOpen.value = true;
};

const removeSection = () => {
    const found = removing.value ? findSection(removing.value.id) : null;

    if (found) {
        (
            (layout.value as Record<string, any>)[found.area] as LayoutSection[]
        ).splice(found.index, 1);

        if (selectedSectionId.value === found.section.id) {
            selection.value = null;
        }
    }

    removeOpen.value = false;
};

/* ---------------------------------------------------------------- Unsaved-changes guard */

const leaveOpen = ref(false);
const pendingUrl = ref<string | null>(null);
let leaving = false;

const removeBeforeListener = router.on('before', (event) => {
    const visit = event.detail.visit;

    if (
        leaving ||
        !isDirty.value ||
        visit.method !== 'get' ||
        visit.url.pathname === window.location.pathname
    ) {
        return;
    }

    pendingUrl.value = visit.url.href;
    leaveOpen.value = true;

    return false;
});

onBeforeUnmount(removeBeforeListener);

useEventListener(window, 'beforeunload', (event: BeforeUnloadEvent) => {
    if (isDirty.value) {
        event.preventDefault();
    }
});

const leave = () => {
    leaving = true;
    leaveOpen.value = false;

    if (pendingUrl.value) {
        router.visit(pendingUrl.value);
    }
};

const backUrl = computed(() =>
    props.target.type === 'template'
        ? websiteBuilder.templates().url
        : props.target.page_id
          ? cmsPages.show({ page: props.target.page_id }).url
          : websiteBuilder.templates().url,
);

const statusLabel = computed(() => {
    if (isDirty.value) {
        return { text: 'Unsaved changes', variant: 'destructive' as const };
    }

    if (props.publishing.scheduled_at) {
        return {
            text: `Scheduled ${formatDateTime(props.publishing.scheduled_at)}`,
            variant: 'secondary' as const,
        };
    }

    if (props.publishing.has_unpublished_changes) {
        return { text: 'Draft not published', variant: 'secondary' as const };
    }

    return props.publishing.has_published
        ? { text: 'Published', variant: 'outline' as const }
        : { text: 'Using default layout', variant: 'outline' as const };
});

const selectedLanguage = computed(() =>
    props.languages.find((language) => language.code === locale.value),
);
</script>

<template>
    <Head :title="`Builder · ${target.title}`" />
    <Toaster />

    <div class="flex h-dvh flex-col bg-muted/30">
        <!-- Toolbar -->
        <header
            class="flex flex-wrap items-center gap-2 border-b bg-background px-3 py-2"
        >
            <Button as-child size="icon-sm" variant="ghost" aria-label="Back">
                <Link :href="backUrl"><ArrowLeft class="size-4" /></Link>
            </Button>
            <div class="mr-auto min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="truncate text-sm font-semibold">
                        {{ target.title }}
                    </h1>
                    <Badge :variant="statusLabel.variant">{{
                        statusLabel.text
                    }}</Badge>
                    <Badge v-if="!target.page_is_public" variant="outline"
                        >Page {{ target.page_status }}</Badge
                    >
                </div>
                <p class="truncate text-xs text-muted-foreground">
                    {{ target.description }}
                </p>
            </div>

            <select
                v-model="locale"
                class="h-8 rounded-md border bg-background px-2 text-sm"
                aria-label="Language"
            >
                <option
                    v-for="language in languages"
                    :key="language.code"
                    :value="language.code"
                >
                    {{ language.name }}{{ language.is_rtl ? ' (RTL)' : '' }}
                </option>
            </select>
            <select
                v-if="preview.samples.length"
                v-model="sample"
                class="h-8 max-w-48 rounded-md border bg-background px-2 text-sm"
                aria-label="Preview with"
            >
                <option
                    v-for="option in preview.samples"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <div class="flex rounded-md border">
                <Button
                    v-for="[key, icon] in [
                        ['desktop', Monitor],
                        ['tablet', Tablet],
                        ['mobile', Smartphone],
                    ] as const"
                    :key="key"
                    size="icon-sm"
                    :variant="device === key ? 'secondary' : 'ghost'"
                    :aria-label="`${key} preview`"
                    @click="device = key"
                >
                    <component :is="icon" class="size-4" />
                </Button>
            </div>
            <Button
                v-if="target.view_url"
                as-child
                size="icon-sm"
                variant="ghost"
                aria-label="View live page"
            >
                <a :href="target.view_url" target="_blank" rel="noopener"
                    ><ExternalLink class="size-4"
                /></a>
            </Button>
            <Button size="sm" variant="ghost" @click="versionsOpen = true"
                ><History class="size-4" /> History</Button
            >
            <Button
                size="sm"
                variant="ghost"
                :disabled="
                    !canEdit ||
                    processing ||
                    (!publishing.has_unpublished_changes && !isDirty)
                "
                @click="discardOpen = true"
            >
                Discard
            </Button>
            <Button
                size="sm"
                variant="outline"
                :disabled="!canEdit || processing || !isDirty"
                @click="saveDraft"
                >Save draft</Button
            >
            <Button
                v-if="publishing.scheduled_at"
                size="sm"
                variant="outline"
                :disabled="!permissions.can_approve || processing"
                @click="cancelSchedule"
            >
                Cancel schedule
            </Button>
            <Button
                v-else
                size="sm"
                variant="outline"
                :disabled="!permissions.can_approve || processing"
                @click="scheduleOpen = true"
            >
                <CalendarClock class="size-4" /> Schedule
            </Button>
            <Button
                size="sm"
                :disabled="!permissions.can_approve || processing"
                @click="publishOpen = true"
                >Publish</Button
            >
        </header>

        <div
            v-if="errorCount"
            class="border-b border-destructive/40 bg-destructive/10 px-4 py-2 text-sm text-destructive"
        >
            {{ errorCount }} setting{{ errorCount === 1 ? '' : 's' }} need
            attention. Sections with problems are outlined in red.
            <InputError :message="errors.layout" />
        </div>
        <div
            v-if="!permissions.can_approve"
            class="border-b bg-muted px-4 py-1.5 text-xs text-muted-foreground"
        >
            You can save drafts. Publishing needs the CMS approve permission.
        </div>

        <div class="flex min-h-0 flex-1">
            <!-- Structure -->
            <aside
                class="w-72 shrink-0 space-y-5 overflow-y-auto border-r bg-background p-3"
            >
                <template v-if="templateLayout && template">
                    <button
                        type="button"
                        :class="
                            cn(
                                'flex w-full items-center gap-2 rounded-md border px-2 py-1.5 text-sm',
                                selection?.kind === 'template' &&
                                    'border-primary bg-primary/5',
                            )
                        "
                        @click="selection = { kind: 'template' }"
                    >
                        <Settings2 class="size-4" /> Template settings
                    </button>
                    <BuilderSectionList
                        title="Sections above"
                        :sections="templateLayout.sections_above"
                        :blocks="blocks"
                        :block-templates="block_templates"
                        :selected-id="selectedSectionId"
                        :default-locale="default_locale"
                        :disabled="!canEdit"
                        :has-error="sectionHasError('sections_above')"
                        @select="selectById"
                        @remove="confirmRemove"
                    />
                    <BuilderSlotList
                        :template="template"
                        :slots="templateLayout.slots"
                        :selected-key="
                            selection?.kind === 'slot' ? selection.key : null
                        "
                        :disabled="!canEdit"
                        @select="selection = { kind: 'slot', key: $event }"
                    />
                    <BuilderSectionList
                        title="Sections below"
                        :sections="templateLayout.sections_below"
                        :blocks="blocks"
                        :block-templates="block_templates"
                        :selected-id="selectedSectionId"
                        :default-locale="default_locale"
                        :disabled="!canEdit"
                        :has-error="sectionHasError('sections_below')"
                        @select="selectById"
                        @remove="confirmRemove"
                    />
                </template>
                <BuilderSectionList
                    v-else-if="'sections' in layout"
                    title="Sections"
                    :sections="layout.sections"
                    :blocks="blocks"
                    :block-templates="block_templates"
                    :selected-id="selectedSectionId"
                    :default-locale="default_locale"
                    :disabled="!canEdit"
                    :has-error="sectionHasError('sections')"
                    @select="selectById"
                    @remove="confirmRemove"
                />

                <button
                    type="button"
                    :class="
                        cn(
                            'flex w-full items-center gap-2 rounded-md border px-2 py-1.5 text-sm',
                            selection?.kind === 'global' &&
                                'border-primary bg-primary/5',
                        )
                    "
                    @click="selection = { kind: 'global' }"
                >
                    <Settings2 class="size-4" /> Header, announcement &amp;
                    footer
                </button>
            </aside>

            <!-- Preview -->
            <main
                class="relative flex min-w-0 flex-1 flex-col items-center overflow-auto p-3"
            >
                <p
                    v-if="previewError"
                    class="mb-2 rounded-md bg-amber-100 px-3 py-1 text-xs text-amber-900"
                >
                    {{ previewError }} The preview shows the last valid version.
                </p>
                <iframe
                    ref="frame"
                    :key="previewUrl"
                    :src="previewUrl"
                    :title="`Preview of ${target.title}`"
                    :dir="selectedLanguage?.is_rtl ? 'rtl' : 'ltr'"
                    class="h-full min-h-[600px] rounded-md border bg-white shadow-sm transition-[width]"
                    :style="{ width: deviceWidths[device] }"
                />
            </main>

            <!-- Settings -->
            <aside
                class="w-80 shrink-0 overflow-y-auto border-l bg-background p-4"
            >
                <BuilderInspector
                    v-if="selectedSection"
                    :key="selectedSection.section.id"
                    :title="
                        blockFor(selectedSection.section.type)?.label ??
                        selectedSection.section.type
                    "
                    :description="
                        blockFor(selectedSection.section.type)?.description
                    "
                    :fields="
                        blockFor(selectedSection.section.type)?.fields ?? []
                    "
                    :values="selectedSection.section.settings"
                    :section="selectedSection.section"
                    :locale="locale"
                    :default-locale="default_locale"
                    :languages="languages"
                    :options="options"
                    :errors="errors"
                    :error-path="`layout.${selectedSection.area}.${selectedSection.index}`"
                    :auto-translate-enabled="auto_translate_enabled"
                />
                <BuilderInspector
                    v-else-if="selectedSlot"
                    :key="selectedSlot.slot.key"
                    :title="
                        selectedSlot.definition?.label ?? selectedSlot.slot.key
                    "
                    :description="
                        selectedSlot.definition?.required
                            ? 'Required part of this template. It can be moved but not hidden.'
                            : 'Fixed part of this template. Move it, hide it or adjust its settings.'
                    "
                    :fields="selectedSlot.definition?.fields ?? []"
                    :values="selectedSlot.slot.settings"
                    :locale="locale"
                    :default-locale="default_locale"
                    :languages="languages"
                    :options="options"
                    :errors="errors"
                    :error-path="`layout.slots.${selectedSlot.index}`"
                    :auto-translate-enabled="false"
                />
                <BuilderInspector
                    v-else-if="
                        selection?.kind === 'template' &&
                        templateLayout &&
                        template
                    "
                    :title="`${template.label} settings`"
                    :description="template.description"
                    :fields="template.settings"
                    :values="templateLayout.settings"
                    :locale="locale"
                    :default-locale="default_locale"
                    :languages="languages"
                    :options="options"
                    :errors="errors"
                    error-path="layout"
                    :auto-translate-enabled="false"
                />
                <div v-else-if="selection?.kind === 'global'" class="space-y-3">
                    <div>
                        <h2 class="text-sm font-semibold">Global sections</h2>
                        <p class="text-xs text-muted-foreground">
                            Shown on every page and saved immediately (not part
                            of this draft). Reload the preview to see changes.
                        </p>
                    </div>
                    <StorefrontSettingsForm
                        :settings="global_settings"
                        :languages="languages"
                        :default-locale="default_locale"
                        :auto-translate-enabled="auto_translate_enabled"
                        :can-manage="permissions.can_manage_settings"
                        compact
                        @saved="frame?.contentWindow?.location.reload()"
                    />
                </div>
                <div v-else class="space-y-2 text-sm text-muted-foreground">
                    <p class="font-medium text-foreground">
                        Select something to edit
                    </p>
                    <p>
                        Choose a section on the left or click it in the preview.
                        Drag sections to reorder them.
                    </p>
                    <p>Changes stay in your draft until you publish.</p>
                </div>
            </aside>
        </div>
    </div>

    <!-- Publish -->
    <Dialog v-model:open="publishOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Publish {{ target.title }}</DialogTitle>
                <DialogDescription
                    >The current layout goes live straight away and is saved in
                    the version history.</DialogDescription
                >
            </DialogHeader>
            <div class="grid gap-2">
                <Label for="publish-notes">Notes (optional)</Label>
                <Input
                    id="publish-notes"
                    v-model="publishNotes"
                    placeholder="What changed?"
                />
                <InputError :message="errors.notes" />
            </div>
            <DialogFooter>
                <Button variant="outline" @click="publishOpen = false"
                    >Cancel</Button
                >
                <Button :disabled="processing" @click="publish"
                    >Publish now</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Schedule -->
    <Dialog v-model:open="scheduleOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Schedule publishing</DialogTitle>
                <DialogDescription
                    >The draft is saved now and goes live automatically at the
                    chosen time.</DialogDescription
                >
            </DialogHeader>
            <div class="grid gap-2">
                <Label for="publish-at">Publish at</Label>
                <Input
                    id="publish-at"
                    v-model="publishAt"
                    type="datetime-local"
                />
                <InputError :message="errors.publish_at" />
            </div>
            <DialogFooter>
                <Button variant="outline" @click="scheduleOpen = false"
                    >Cancel</Button
                >
                <Button :disabled="processing || !publishAt" @click="schedule"
                    >Schedule</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- History -->
    <Sheet v-model:open="versionsOpen">
        <SheetContent class="overflow-y-auto">
            <SheetHeader>
                <SheetTitle>Version history</SheetTitle>
                <SheetDescription
                    >Every publish is saved. Restoring loads a version into the
                    draft; publish it to make it live.</SheetDescription
                >
            </SheetHeader>
            <ul class="divide-y px-4">
                <li
                    v-for="version in versions"
                    :key="version.id"
                    class="flex items-center justify-between gap-2 py-3 text-sm"
                >
                    <div class="min-w-0">
                        <p class="font-medium">
                            Version {{ version.version_number }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatDateTime(version.created_at)
                            }}<template v-if="version.actor">
                                · {{ version.actor }}</template
                            >
                        </p>
                        <p v-if="version.notes" class="truncate text-xs">
                            {{ version.notes }}
                        </p>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        :disabled="!canEdit"
                        @click="
                            restoring = version;
                            restoreOpen = true;
                        "
                    >
                        Restore
                    </Button>
                </li>
                <li
                    v-if="versions.length === 0"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    Nothing published yet.
                </li>
            </ul>
        </SheetContent>
    </Sheet>

    <ConfirmationModal
        v-model:open="restoreOpen"
        title="Restore this version?"
        :description="`Version ${restoring?.version_number} replaces your current draft. Unsaved changes are lost. The live site does not change until you publish.`"
        confirm-label="Restore"
        :processing="processing"
        @confirm="restore"
    />
    <ConfirmationModal
        v-model:open="discardOpen"
        title="Discard the draft?"
        description="All unpublished changes are removed and the editor goes back to the published layout."
        confirm-label="Discard"
        variant="destructive"
        :processing="processing"
        @confirm="discard"
    />
    <ConfirmationModal
        v-model:open="removeOpen"
        title="Delete this section?"
        description="The section and its content are removed from the draft. You can undo this by discarding the draft before saving."
        confirm-label="Delete"
        variant="destructive"
        @confirm="removeSection"
    />
    <ConfirmationModal
        v-model:open="leaveOpen"
        title="Leave without saving?"
        description="You have unsaved changes in the builder. They will be lost if you leave."
        confirm-label="Leave"
        variant="destructive"
        @confirm="leave"
    />
</template>
