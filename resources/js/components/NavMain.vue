<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem, NavSection } from '@/types';

const props = defineProps<{
    items: NavItem[];
    sections?: NavSection[];
    label?: string;
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();

const isItemActive = (item: NavItem) => isCurrentOrParentUrl(item.href);

const isSectionActive = (section: NavSection) =>
    section.items.some((item) => isItemActive(item));
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>{{ label ?? 'Platform' }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isItemActive(item)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>

            <Collapsible
                v-for="section in sections ?? []"
                :key="section.title"
                as-child
                :default-open="isSectionActive(section)"
                class="group/collapsible"
            >
                <SidebarMenuItem>
                    <CollapsibleTrigger as-child>
                        <SidebarMenuButton
                            :is-active="isSectionActive(section)"
                            :tooltip="section.title"
                        >
                            <component :is="section.icon" v-if="section.icon" />
                            <span>{{ section.title }}</span>
                            <ChevronRight
                                class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                            />
                        </SidebarMenuButton>
                    </CollapsibleTrigger>

                    <CollapsibleContent>
                        <SidebarMenuSub>
                            <SidebarMenuSubItem
                                v-for="item in section.items"
                                :key="`${section.title}-${item.title}`"
                            >
                                <SidebarMenuSubButton
                                    as-child
                                    :is-active="isItemActive(item)"
                                >
                                    <Link :href="item.href">
                                        <component
                                            :is="item.icon"
                                            v-if="item.icon"
                                        />
                                        <span>{{ item.title }}</span>
                                    </Link>
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </CollapsibleContent>
                </SidebarMenuItem>
            </Collapsible>
        </SidebarMenu>
    </SidebarGroup>
</template>
