<script setup lang="ts">
import { Download } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { ReportExportFormat } from '@/lib/reports';
import { reportExportFormats } from '@/lib/reports';

defineProps<{
    /** Builds the download URL of the report in a format (the report's own route with `format`). */
    urlFor: (format: ReportExportFormat) => string;
}>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button variant="outline" size="sm" class="h-9 gap-2">
                <Download class="size-4" />
                <span class="hidden sm:inline">Export</span>
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-44">
            <DropdownMenuItem
                v-for="format in reportExportFormats"
                :key="format.value"
                as-child
            >
                <a :href="urlFor(format.value)" download>{{ format.label }}</a>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
