<script setup lang="ts">
import { Link, router, usePage, usePoll } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatDateTime } from '@/lib/display';
import notificationRoutes from '@/routes/notifications';
import type { NotificationItem } from '@/types';

/**
 * Admin header bell (NTF-001): unread count and the latest notifications from the shared `notificationBell` prop,
 * refreshed every minute with a partial reload. Opening an item marks it read and goes to its record.
 */
const page = usePage();
const notifications = computed(() => page.props.notificationBell);
const unread = computed(() => notifications.value?.unread ?? 0);
const recent = computed<NotificationItem[]>(
    () => notifications.value?.recent ?? [],
);

usePoll(60000, { only: ['notificationBell'] });

const open = (item: NotificationItem) => {
    router.post(notificationRoutes.open(item.id).url);
};

const markAllRead = () => {
    router.patch(
        notificationRoutes.readAll().url,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            only: ['notificationBell'],
        },
    );
};
</script>

<template>
    <DropdownMenu v-if="notifications">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="`Notifications (${unread} unread)`"
            >
                <Bell class="size-5" />
                <span
                    v-if="unread > 0"
                    class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-semibold text-white"
                >
                    {{ unread > 99 ? '99+' : unread }}
                </span>
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-80">
            <DropdownMenuLabel class="flex items-center justify-between gap-2">
                <span>Notifications</span>
                <Button
                    v-if="unread > 0"
                    variant="ghost"
                    size="sm"
                    class="h-7 px-2 text-xs"
                    @click.stop="markAllRead"
                >
                    <CheckCheck class="size-3.5" />
                    Mark all read
                </Button>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <p
                v-if="recent.length === 0"
                class="px-2 py-6 text-center text-sm text-muted-foreground"
            >
                You're all caught up.
            </p>
            <DropdownMenuItem
                v-for="item in recent"
                :key="item.id"
                class="flex cursor-pointer flex-col items-start gap-0.5 py-2"
                @select="open(item)"
            >
                <span class="flex w-full items-start gap-2">
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="item.read_at ? 'bg-transparent' : 'bg-primary'"
                    />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate text-sm"
                            :class="{ 'font-semibold': !item.read_at }"
                        >
                            {{ item.title }}
                        </span>
                        <span
                            class="line-clamp-2 text-xs text-muted-foreground"
                        >
                            {{ item.body }}
                        </span>
                        <span class="text-[11px] text-muted-foreground">
                            {{ formatDateTime(item.created_at) }}
                        </span>
                    </span>
                </span>
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem as-child>
                <Link
                    :href="notificationRoutes.index().url"
                    class="w-full justify-center text-sm"
                >
                    View all notifications
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
