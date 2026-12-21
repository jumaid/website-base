import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import { registerServiceWorker } from '@/composables/usePushNotifications';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import WebsiteLayout from '@/layouts/WebsiteLayout.vue';
import ProfileLayout from '@/layouts/management/profile/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'management/WebsiteBuilder/Editor':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('management/profile/'):
                return [AppLayout, ProfileLayout];
            case name.startsWith('website/'):
                return WebsiteLayout;
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

// Light / dark mode is an admin preference: the storefront root view (`data-storefront`) has its own styles...
if (
    typeof document === 'undefined' ||
    !document.documentElement.hasAttribute('data-storefront')
) {
    initializeTheme();
}

// This will listen for flash toast data from the server...
initializeFlashToast();

// Service worker for the installable PWA (push notifications + offline page)...
registerServiceWorker();
