<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount } from 'vue';
import {
    Briefcase,
    CircleDollarSign,
    Globe,
    Layers,
    LayoutGrid,
    Percent,
    Settings,
    Shield,
    Users,
    ScrollText,
    TriangleAlert,
    Newspaper,
    Tags,
    Menu,
    PanelsTopLeft,
    Megaphone,
    House,
    LayoutTemplate,
    Images,
    Mail,
    MailCheck,
    Send,
    Target,
    UsersRound,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import failedJobs from '@/routes/failed-jobs';
import auditLogs from '@/routes/management/audit-logs';
import businessSettings from '@/routes/business-settings';
import customers from '@/routes/customers';
import cmsArticles from '@/routes/cms/articles';
import cmsPages from '@/routes/cms/pages';
import cmsTaxonomies from '@/routes/cms/taxonomies';
import currencies from '@/routes/currencies';
import emailTemplates from '@/routes/email-templates';
import languages from '@/routes/languages';
import customerSegments from '@/routes/customer-segments';
import marketingCampaigns from '@/routes/marketing-campaigns';
import marketingMessages from '@/routes/marketing-messages';
import newsletterSubscribers from '@/routes/newsletter-subscribers';
import roles from '@/routes/management/roles';
import referenceData from '@/routes/reference-data';
import storefrontNavigation from '@/routes/storefront/navigation';
import storefrontSettings from '@/routes/storefront/settings';
import taxes from '@/routes/taxes';
import users from '@/routes/management/users';
import media from '@/routes/media';
import websiteBuilder from '@/routes/website-builder';
import type { NavItem, NavSection } from '@/types';

const page = usePage();
const { isMobile, setOpenMobile } = useSidebar();

// The sidebar persists across Inertia visits, so close the mobile sheet once a navigation completes.
const removeNavigateListener = router.on('navigate', () => {
    if (isMobile.value) {
        setOpenMobile(false);
    }
});

onBeforeUnmount(removeNavigateListener);

const platformNavItems = computed<NavItem[]>(() => {
    return [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];
});

const platformNavSections = computed<NavSection[]>(() => {
    const sections: NavSection[] = [];

    if ((page.props.auth.permissions ?? []).includes('cms.view')) {
        sections.push({
            title: 'Website',
            icon: Globe,
            items: [
                {
                    title: 'Homepage',
                    href: websiteBuilder.homepage(),
                    icon: House,
                },
                {
                    title: 'Templates',
                    href: websiteBuilder.templates(),
                    icon: LayoutTemplate,
                },
                {
                    title: 'CMS Pages',
                    href: cmsPages.index(),
                    icon: ScrollText,
                },
                {
                    title: 'Articles',
                    href: cmsArticles.index(),
                    icon: Newspaper,
                },
                {
                    title: 'Categories & Tags',
                    href: cmsTaxonomies.index({ taxonomy: 'categories' }),
                    icon: Tags,
                },
                {
                    title: 'Media Library',
                    href: media.index(),
                    icon: Images,
                },
                {
                    title: 'Navigation Menus',
                    href: storefrontNavigation.index(),
                    icon: Menu,
                },
                {
                    title: 'Storefront Settings',
                    href: storefrontSettings.edit(),
                    icon: PanelsTopLeft,
                },
                {
                    title: 'Email Templates',
                    href: emailTemplates.index(),
                    icon: Mail,
                },
            ],
        });
    }

    if ((page.props.auth.permissions ?? []).includes('marketing.view')) {
        sections.push({
            title: 'Marketing',
            icon: Megaphone,
            items: [
                {
                    title: 'Campaigns',
                    href: marketingCampaigns.index(),
                    icon: Target,
                },
                {
                    title: 'Customer Segments',
                    href: customerSegments.index(),
                    icon: UsersRound,
                },
                {
                    title: 'Messages',
                    href: marketingMessages.index(),
                    icon: Send,
                },
                {
                    title: 'Newsletter Subscribers',
                    href: newsletterSubscribers.index(),
                    icon: MailCheck,
                },
            ],
        });
    }

    if ((page.props.auth.permissions ?? []).includes('customers.view')) {
        sections.push({
            title: 'Customers',
            icon: Users,
            items: [
                {
                    title: 'Customers',
                    href: customers.index(),
                    icon: Users,
                },
            ],
        });
    }

    return sections;
});

const configurationNavSections = computed<NavSection[]>(() => {
    const sections: NavSection[] = [];

    if ((page.props.auth.permissions ?? []).includes('settings.manage')) {
        sections.push({
            title: 'General',
            icon: Settings,
            items: [
                {
                    title: 'Business Settings',
                    href: businessSettings.edit(),
                    icon: Briefcase,
                },
                {
                    title: 'Reference Data',
                    href: referenceData.index(),
                    icon: Layers,
                },
            ],
        });

        sections.push({
            title: 'Finance',
            icon: CircleDollarSign,
            items: [
                {
                    title: 'Taxes',
                    href: taxes.index(),
                    icon: Percent,
                },
                {
                    title: 'Currencies',
                    href: currencies.index(),
                    icon: CircleDollarSign,
                },
            ],
        });

        sections.push({
            title: 'Localization',
            icon: Globe,
            items: [
                {
                    title: 'Languages',
                    href: languages.index(),
                    icon: Globe,
                },
            ],
        });
    }

    sections.push({
        title: 'Access Control',
        icon: Shield,
        items: [
            {
                title: 'Users',
                href: users.index(),
                icon: Users,
            },
            {
                title: 'Roles',
                href: roles.index(),
                icon: Shield,
            },
        ],
    });

    return sections;
});

const configurationNavItems = computed<NavItem[]>(() => {
    return configurationNavSections.value.flatMap((section) => section.items);
});

const hasConfigurationItems = computed(
    () => configurationNavItems.value.length > 0,
);

const monitoringNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Audit Logs',
            href: auditLogs.index(),
            icon: ScrollText,
        },
    ];

    if ((page.props.auth.permissions ?? []).includes('audit.view')) {
        items.push({
            title: 'Failed Jobs',
            href: failedJobs.index(),
            icon: TriangleAlert,
        });
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Website',
        href: '/',
        icon: Globe,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                :items="platformNavItems"
                :sections="platformNavSections"
                label="Platform"
            />
            <NavMain
                v-if="hasConfigurationItems"
                :items="[]"
                :sections="configurationNavSections"
                label="Configurations"
            />
            <NavMain :items="monitoringNavItems" label="Monitoring" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
