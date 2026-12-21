<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MoreVertical } from '@lucide/vue';
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

type RowActionItem = {
    key: string;
    label: string;
    icon?: Component;
    href?: string | any;
    onSelect?: () => void;
    destructive?: boolean;
    disabled?: boolean;
};

type Props = {
    items: RowActionItem[];
    triggerLabel?: string;
};

withDefaults(defineProps<Props>(), {
    triggerLabel: '',
});
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                class="h-9 min-w-9 justify-center gap-1 px-2"
                :aria-label="triggerLabel"
            >
                <MoreVertical class="size-4" />
                <span class="sm:hidden" v-if="triggerLabel != ''">{{
                    triggerLabel
                }}</span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-52">
            <template v-for="item in items" :key="item.key">
                <DropdownMenuItem
                    v-if="item.href"
                    :as-child="true"
                    :disabled="item.disabled"
                    :class="
                        cn(
                            'px-0',
                            item.destructive &&
                                'text-destructive focus:text-destructive',
                        )
                    "
                >
                    <Link
                        :href="item.href"
                        class="flex w-full items-center gap-2 px-2 py-1.5"
                    >
                        <component
                            :is="item.icon"
                            v-if="item.icon"
                            class="size-4"
                        />
                        <span>{{ item.label }}</span>
                    </Link>
                </DropdownMenuItem>

                <DropdownMenuItem
                    v-else
                    :disabled="item.disabled"
                    :variant="item.destructive ? 'destructive' : 'default'"
                    :class="
                        cn(
                            item.destructive &&
                                'text-destructive focus:text-destructive',
                        )
                    "
                    @select="item.onSelect?.()"
                >
                    <component
                        :is="item.icon"
                        v-if="item.icon"
                        class="size-4"
                    />
                    <span>{{ item.label }}</span>
                </DropdownMenuItem>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
