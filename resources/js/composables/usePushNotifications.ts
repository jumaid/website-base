import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

/**
 * Web Push on this device for the signed-in user (admin or customer): support/permission state, subscribe and
 * unsubscribe. The subscription is saved server-side via the `push-subscriptions` routes; the service worker
 * (`public/sw.js`, registered by `registerServiceWorker()`) shows the notifications.
 *
 * iPhone/iPad only allow push for a site added to the Home Screen (iOS 16.4+); `needsInstall` flags that case.
 *
 * Pass `subscribeUrl` to save the subscription somewhere else, e.g. a guest order (`guest_push_url`). The browser's
 * subscription may then already belong to another order or account, so it only counts as on once saved from here
 * (remembered per URL on this device).
 */
export type PushState =
    | 'unsupported'
    | 'needs-install'
    | 'denied'
    | 'subscribed'
    | 'unsubscribed';

function urlBase64ToUint8Array(base64: string): Uint8Array<ArrayBuffer> {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    const output = new Uint8Array(new ArrayBuffer(raw.length));

    for (let i = 0; i < raw.length; i++) {
        output[i] = raw.charCodeAt(i);
    }

    return output;
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function isIos(): boolean {
    return /iphone|ipad|ipod/i.test(navigator.userAgent);
}

export function isStandalone(): boolean {
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        (navigator as Navigator & { standalone?: boolean }).standalone === true
    );
}

export function registerServiceWorker(): void {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Registration fails on insecure origins; the app works without it.
        });
    });
}

const savedKey = (url: string) => `push-saved:${url}`;

function rememberSaved(url: string, saved: boolean): void {
    try {
        if (saved) {
            window.localStorage.setItem(savedKey(url), '1');
        } else {
            window.localStorage.removeItem(savedKey(url));
        }
    } catch {
        // Private mode without storage: the card just shows "off" next time.
    }
}

function wasSaved(url: string): boolean {
    try {
        return window.localStorage.getItem(savedKey(url)) === '1';
    } catch {
        return false;
    }
}

export function usePushNotifications(options: { subscribeUrl?: string } = {}) {
    const page = usePage();
    const state = ref<PushState>('unsupported');
    const busy = ref(false);
    const error = ref<string | null>(null);

    const vapidPublicKey = computed(
        () => page.props.push?.vapidPublicKey ?? null,
    );
    const customUrl = options.subscribeUrl ?? null;
    const endpointUrl = computed(
        () =>
            customUrl ?? page.props.push?.subscribeUrl ?? '/push-subscriptions',
    );

    const isSupported = () =>
        typeof window !== 'undefined' &&
        'serviceWorker' in navigator &&
        'PushManager' in window &&
        'Notification' in window;

    async function send(method: 'POST' | 'DELETE', body: object) {
        const response = await fetch(endpointUrl.value, {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify(body),
        });

        if (!response.ok) {
            throw new Error(`Request failed (${response.status})`);
        }
    }

    async function refresh() {
        if (!vapidPublicKey.value) {
            state.value = 'unsupported';

            return;
        }

        if (!isSupported()) {
            state.value =
                isIos() && !isStandalone() ? 'needs-install' : 'unsupported';

            return;
        }

        if (Notification.permission === 'denied') {
            state.value = 'denied';

            return;
        }

        const registration = await navigator.serviceWorker.getRegistration();
        const subscription = await registration?.pushManager.getSubscription();
        const savedHere = customUrl === null || wasSaved(customUrl);
        state.value = subscription && savedHere ? 'subscribed' : 'unsubscribed';
    }

    async function subscribe() {
        if (!vapidPublicKey.value || !isSupported()) {
            return;
        }

        busy.value = true;
        error.value = null;

        try {
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                state.value =
                    permission === 'denied' ? 'denied' : 'unsubscribed';

                return;
            }

            const registration =
                (await navigator.serviceWorker.getRegistration()) ??
                (await navigator.serviceWorker.register('/sw.js'));
            await navigator.serviceWorker.ready;

            const subscription =
                (await registration.pushManager.getSubscription()) ??
                (await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(
                        vapidPublicKey.value,
                    ),
                }));

            const encoding = (
                PushManager as unknown as {
                    supportedContentEncodings?: string[];
                }
            ).supportedContentEncodings ?? ['aesgcm'];

            await send('POST', {
                ...subscription.toJSON(),
                content_encoding: encoding.includes('aes128gcm')
                    ? 'aes128gcm'
                    : 'aesgcm',
            });

            if (customUrl !== null) {
                rememberSaved(customUrl, true);
            }

            state.value = 'subscribed';
        } catch (exception) {
            error.value =
                exception instanceof Error
                    ? exception.message
                    : String(exception);
        } finally {
            busy.value = false;
        }
    }

    async function unsubscribe() {
        busy.value = true;
        error.value = null;

        try {
            const registration =
                await navigator.serviceWorker.getRegistration();
            const subscription =
                await registration?.pushManager.getSubscription();

            if (subscription) {
                await send('DELETE', { endpoint: subscription.endpoint });

                // A guest order only lets go of the subscription; the browser keeps it for other orders/accounts.
                if (customUrl === null) {
                    await subscription.unsubscribe();
                }
            }

            if (customUrl !== null) {
                rememberSaved(customUrl, false);
            }

            state.value = 'unsubscribed';
        } catch (exception) {
            error.value =
                exception instanceof Error
                    ? exception.message
                    : String(exception);
        } finally {
            busy.value = false;
        }
    }

    onMounted(() => {
        void refresh();
    });

    return { state, busy, error, subscribe, unsubscribe, refresh };
}
