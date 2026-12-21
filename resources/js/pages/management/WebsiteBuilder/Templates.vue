<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { House, LayoutTemplate } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/display';
import cmsPages from '@/routes/cms/pages';
import websiteBuilder from '@/routes/website-builder';

defineProps<{
    templates: Array<{
        key: string;
        label: string;
        description: string;
        slot_count: number;
        is_customised: boolean;
        has_unpublished_changes: boolean;
        published_at: string | null;
        scheduled_at: string | null;
    }>;
    homepage_id: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Website templates', href: websiteBuilder.templates() },
        ],
    },
});
</script>

<template>
    <Head title="Website templates" />

    <div class="space-y-6 p-4">
        <Heading
            title="Website builder"
            description="Design the homepage and the shared templates used by the blog and every article page. Individual pages are edited from CMS pages."
        />

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-if="homepage_id"
                class="flex flex-col justify-between gap-4 rounded-md border p-4"
            >
                <div class="space-y-1">
                    <div class="flex items-center gap-2 font-medium">
                        <House class="size-4" /> Homepage
                    </div>
                    <p class="text-sm text-muted-foreground">
                        The landing page of the storefront, built from sections.
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button as-child size="sm">
                        <Link
                            :href="
                                websiteBuilder.edit({
                                    targetType: 'page',
                                    target: homepage_id,
                                }).url
                            "
                            >Edit in builder</Link
                        >
                    </Button>
                    <Button as-child size="sm" variant="outline">
                        <Link :href="cmsPages.show({ page: homepage_id }).url"
                            >Page details</Link
                        >
                    </Button>
                </div>
            </div>

            <div
                v-for="template in templates"
                :key="template.key"
                class="flex flex-col justify-between gap-4 rounded-md border p-4"
            >
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2 font-medium">
                        <LayoutTemplate class="size-4" /> {{ template.label }}
                        <Badge
                            v-if="template.has_unpublished_changes"
                            variant="secondary"
                            >Draft</Badge
                        >
                        <Badge v-if="template.scheduled_at" variant="secondary"
                            >Scheduled
                            {{ formatDateTime(template.scheduled_at) }}</Badge
                        >
                        <Badge v-if="!template.is_customised" variant="outline"
                            >Default</Badge
                        >
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ template.description }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ template.slot_count }} fixed parts
                        <template v-if="template.published_at">
                            · published
                            {{
                                formatDateTime(template.published_at)
                            }}</template
                        >
                    </p>
                </div>
                <div>
                    <Button as-child size="sm">
                        <Link
                            :href="
                                websiteBuilder.edit({
                                    targetType: 'template',
                                    target: template.key,
                                }).url
                            "
                            >Edit in builder</Link
                        >
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
