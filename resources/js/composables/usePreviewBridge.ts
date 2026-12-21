import { useHttp } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { useStorefront } from '@/composables/useStorefront';
import websiteBuilder from '@/routes/website-builder';
import type { BuilderSection, RenderedTemplate } from '@/types';

/** Messages exchanged between the builder editor and the preview iframe. */
export const BUILDER_MESSAGE_SOURCE = 'website-builder';
export const PREVIEW_MESSAGE_SOURCE = 'website-preview';

export type BuilderToPreviewMessage =
    | { source: typeof BUILDER_MESSAGE_SOURCE; type: 'layout'; layout: unknown }
    | {
          source: typeof BUILDER_MESSAGE_SOURCE;
          type: 'select';
          id: string | null;
      };

export type PreviewToBuilderMessage =
    | { source: typeof PREVIEW_MESSAGE_SOURCE; type: 'ready' }
    | { source: typeof PREVIEW_MESSAGE_SOURCE; type: 'select'; id: string }
    | { source: typeof PREVIEW_MESSAGE_SOURCE; type: 'error'; message: string };

const sectionsOverride = shallowRef<BuilderSection[] | null>(null);
const templateOverride = shallowRef<RenderedTemplate | null>(null);
const selectedId = ref<string | null>(null);

/**
 * Preview-mode bridge (only active inside the builder iframe): live layout updates and click-to-select.
 * Outside the builder it is inert and pages render their own props.
 */
export function usePreviewBridge() {
    const { shell, locale } = useStorefront();
    const preview = computed(() => shell.value?.preview ?? null);
    const { active, select } = usePreviewSelection();

    const http = useHttp<
        { layout: Record<string, any> | null; locale: string },
        { sections?: BuilderSection[]; template?: RenderedTemplate }
    >({
        layout: null,
        locale: '',
    });

    let pending: unknown = null;
    let running = false;

    const post = (message: PreviewToBuilderMessage) => {
        window.parent.postMessage(message, window.location.origin);
    };

    const resolve = async (layout: unknown) => {
        if (!preview.value) {
            return;
        }

        if (running) {
            pending = layout;

            return;
        }

        running = true;
        http.layout = layout as Record<string, any>;
        http.locale = locale.value;

        try {
            const response = await http.post(
                websiteBuilder.resolve({
                    targetType: preview.value.target_type,
                    target: preview.value.target_id,
                }).url,
            );

            if (response.sections) {
                sectionsOverride.value = response.sections;
            }

            if (response.template) {
                templateOverride.value = response.template;
            }
        } catch {
            post({
                source: PREVIEW_MESSAGE_SOURCE,
                type: 'error',
                message: 'Some settings are not valid yet.',
            });
        } finally {
            running = false;

            if (pending !== null) {
                const next = pending;
                pending = null;
                void resolve(next);
            }
        }
    };

    const onMessage = (event: MessageEvent<BuilderToPreviewMessage>) => {
        if (
            event.origin !== window.location.origin ||
            event.data?.source !== BUILDER_MESSAGE_SOURCE
        ) {
            return;
        }

        if (event.data.type === 'layout') {
            void resolve(event.data.layout);
        }

        if (event.data.type === 'select') {
            selectedId.value = event.data.id;
            const element = event.data.id
                ? document.querySelector(
                      `[data-builder-id="${CSS.escape(event.data.id)}"]`,
                  )
                : null;
            element?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    onMounted(() => {
        if (active.value) {
            window.addEventListener('message', onMessage);
            post({ source: PREVIEW_MESSAGE_SOURCE, type: 'ready' });
        }
    });

    onBeforeUnmount(() => {
        window.removeEventListener('message', onMessage);
        sectionsOverride.value = null;
        templateOverride.value = null;
    });

    return { active, sectionsOverride, templateOverride, selectedId, select };
}

/** Read-only access for nested components (no listeners registered). */
export function usePreviewSelection() {
    const { shell } = useStorefront();
    const active = computed(
        () =>
            Boolean(shell.value?.preview) &&
            typeof window !== 'undefined' &&
            window.parent !== window,
    );

    const select = (id: string) => {
        if (!active.value) {
            return;
        }

        selectedId.value = id;
        window.parent.postMessage(
            {
                source: PREVIEW_MESSAGE_SOURCE,
                type: 'select',
                id,
            } satisfies PreviewToBuilderMessage,
            window.location.origin,
        );
    };

    return { active, selectedId, select };
}
