import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { StorefrontPrice, StorefrontShell } from '@/types';

/**
 * Storefront shell (shared by `HandleStorefrontRequests` / the builder preview) plus translated UI strings
 * and locale-aware price formatting.
 */
export function useStorefront() {
    const page = usePage<{ storefront?: StorefrontShell }>();

    const shell = computed(() => page.props.storefront as StorefrontShell);
    const locale = computed(() => shell.value?.locale.code ?? 'en');
    const isRtl = computed(() => shell.value?.locale.is_rtl ?? false);
    const isPreview = computed(() => Boolean(shell.value?.preview));

    /**
     * Storefront URLs from the `@/routes/website/*` Wayfinder helpers point at the site root (the default language);
     * other languages live under `/{locale}` (see App\Support\StorefrontUrl), so prefix them here.
     */
    const localizeUrl = (url: string): string => {
        if (!shell.value || locale.value === shell.value.default_locale) {
            return url;
        }

        return url === '/' ? `/${locale.value}` : `/${locale.value}${url}`;
    };

    /** UI string by key with `:name` replacements. */
    const t = (
        key: string,
        replacements: Record<string, string | number> = {},
    ): string => {
        let value = shell.value?.strings[key] ?? key;

        Object.entries(replacements).forEach(([name, replacement]) => {
            value = value.replaceAll(`:${name}`, String(replacement));
        });

        return value;
    };

    const formatPrice = (price: StorefrontPrice | null | undefined): string => {
        if (!price) {
            return t('price_unavailable');
        }

        const decimals =
            shell.value?.currencies.find(
                (currency) => currency.code === price.currency,
            )?.decimal_places ?? 2;

        try {
            return new Intl.NumberFormat(locale.value, {
                style: 'currency',
                currency: price.currency,
                minimumFractionDigits: 0,
                maximumFractionDigits: decimals,
            }).format(Number(price.amount));
        } catch {
            return `${price.currency} ${Number(price.amount).toFixed(decimals)}`;
        }
    };

    const formatDate = (value: string | null): string =>
        value
            ? new Intl.DateTimeFormat(locale.value, {
                  dateStyle: 'medium',
              }).format(new Date(value))
            : '';

    return {
        shell,
        locale,
        isRtl,
        isPreview,
        localizeUrl,
        t,
        formatPrice,
        formatDate,
    };
}
