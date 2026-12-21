import type { StorefrontSeo } from '@/types';

/** Shared class helpers for storefront blocks and templates. */

export const aspectClass = (ratio: string | null | undefined): string =>
    ({
        square: 'aspect-square',
        portrait: 'aspect-[4/5]',
        landscape: 'aspect-[4/3]',
        wide: 'aspect-video',
        auto: '',
    })[ratio ?? 'square'] ?? 'aspect-square';

export const gridColumnsClass = (
    columns: string | number | null | undefined,
): string =>
    ({
        '2': 'grid-cols-2',
        '3': 'grid-cols-2 lg:grid-cols-3',
        '4': 'grid-cols-2 md:grid-cols-3 lg:grid-cols-4',
    })[String(columns ?? '3')] ?? 'grid-cols-2 lg:grid-cols-3';

export const contentWidthClass = (width: string | null | undefined): string =>
    ({
        narrow: 'max-w-2xl',
        normal: 'max-w-4xl',
        wide: 'max-w-6xl',
    })[width ?? 'normal'] ?? 'max-w-4xl';

/** Opens external links in a new tab; internal storefront paths stay in the SPA. */
export const isExternalUrl = (url: string | null | undefined): boolean =>
    Boolean(url && /^(https?:)?\/\//i.test(url));

/** SEO for private storefront pages (account, unsubscribe): never indexed. */
export const privatePageSeo: StorefrontSeo = {
    title: null,
    description: null,
    og_title: null,
    og_description: null,
    image: null,
    canonical_url: null,
    noindex: true,
    nofollow: true,
};
