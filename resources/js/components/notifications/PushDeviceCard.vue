<script setup lang="ts">
import { BellOff, BellRing, Download } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { usePushNotifications } from '@/composables/usePushNotifications';
import { usePwaInstall } from '@/composables/usePwaInstall';

/**
 * "This device" card: turn push notifications on/off for the current browser and install the app (PWA). Shared by
 * the admin profile and the storefront account page; labels are passed in so the storefront can translate them.
 */
const props = withDefaults(
    defineProps<{
        /** Save the subscription here instead of on the signed-in user (guest orders). */
        subscribeUrl?: string;
        /** Shown under the title, e.g. what the notifications are about. */
        hint?: string;
        labels?: {
            title: string;
            enable: string;
            disable: string;
            enabled: string;
            disabled: string;
            denied: string;
            needsInstall: string;
            unsupported: string;
            install: string;
            iosHint: string;
        };
    }>(),
    {
        labels: () => ({
            title: 'This device',
            enable: 'Turn on push notifications',
            disable: 'Turn off',
            enabled: 'Push notifications are on for this device.',
            disabled: 'Push notifications are off for this device.',
            denied: 'Notifications are blocked for this site. Allow them in your browser settings, then reload.',
            needsInstall:
                'On iPhone and iPad, add this app to your Home Screen first (Share → Add to Home Screen), then open it from there to turn on notifications.',
            unsupported: 'This browser does not support push notifications.',
            install: 'Install app',
            iosHint: 'To install, tap Share → Add to Home Screen.',
        }),
    },
);

const push = usePushNotifications({ subscribeUrl: props.subscribeUrl });
const pwa = usePwaInstall();

const message = computed(
    () =>
        ({
            subscribed: props.labels.enabled,
            unsubscribed: props.labels.disabled,
            denied: props.labels.denied,
            'needs-install': props.labels.needsInstall,
            unsupported: props.labels.unsupported,
        })[push.state.value],
);
</script>

<template>
    <div class="space-y-3 rounded-md border p-4">
        <p class="text-sm font-medium">{{ labels.title }}</p>
        <p v-if="hint" class="text-sm text-muted-foreground">{{ hint }}</p>
        <p class="text-sm text-muted-foreground">{{ message }}</p>
        <p v-if="push.error.value" class="text-sm text-destructive">
            {{ push.error.value }}
        </p>

        <div class="flex flex-wrap gap-2">
            <Button
                v-if="push.state.value === 'unsubscribed'"
                type="button"
                size="sm"
                :disabled="push.busy.value"
                @click="push.subscribe"
            >
                <BellRing class="size-4" />
                {{ labels.enable }}
            </Button>
            <Button
                v-else-if="push.state.value === 'subscribed'"
                type="button"
                size="sm"
                variant="outline"
                :disabled="push.busy.value"
                @click="push.unsubscribe"
            >
                <BellOff class="size-4" />
                {{ labels.disable }}
            </Button>
            <Button
                v-if="pwa.canInstall.value"
                type="button"
                size="sm"
                variant="outline"
                @click="pwa.install"
            >
                <Download class="size-4" />
                {{ labels.install }}
            </Button>
        </div>

        <p
            v-if="pwa.showIosHint.value && push.state.value !== 'needs-install'"
            class="text-xs text-muted-foreground"
        >
            {{ labels.iosHint }}
        </p>
    </div>
</template>
