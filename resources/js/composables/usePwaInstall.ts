import { onBeforeUnmount, onMounted, ref } from 'vue';
import { isStandalone } from '@/composables/usePushNotifications';

type BeforeInstallPromptEvent = Event & {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
};

let deferredPrompt: BeforeInstallPromptEvent | null = null;

if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event as BeforeInstallPromptEvent;
        window.dispatchEvent(new Event('pwa-installable'));
    });
}

/**
 * "Install app" support: `canInstall` is true when the browser offers an install prompt (Chrome, Edge, Android).
 * Safari has no prompt, so `showIosHint` tells iPhone/iPad users to use Share → Add to Home Screen.
 */
export function usePwaInstall() {
    const canInstall = ref(false);
    const installed = ref(false);
    const showIosHint = ref(false);

    const sync = () => {
        installed.value = isStandalone();
        canInstall.value = !installed.value && deferredPrompt !== null;
    };

    async function install() {
        if (!deferredPrompt) {
            return;
        }

        await deferredPrompt.prompt();
        const choice = await deferredPrompt.userChoice;
        deferredPrompt = null;
        installed.value = choice.outcome === 'accepted';
        canInstall.value = false;
    }

    onMounted(() => {
        sync();
        showIosHint.value =
            !installed.value && /iphone|ipad|ipod/i.test(navigator.userAgent);
        window.addEventListener('pwa-installable', sync);
        window.addEventListener('appinstalled', sync);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('pwa-installable', sync);
        window.removeEventListener('appinstalled', sync);
    });

    return { canInstall, installed, showIosHint, install };
}
