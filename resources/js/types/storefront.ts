/** Storefront (public website) payload types — mirror `App\Services\Storefront\*`. */

export type StorefrontLocale = {
    code: string;
    name: string;
    native_name: string;
    is_rtl: boolean;
    is_default?: boolean;
};

export type StorefrontCurrency = {
    code: string;
    symbol: string;
    decimal_places: number;
};

export type StorefrontLink = {
    label: string;
    url: string;
    open_in_new_tab: boolean;
    is_external: boolean;
};

export type StorefrontPreviewContext = {
    target_type: 'page' | 'template';
    target_id: string;
    sample: string | null;
};

export type StorefrontShell = {
    site: { name: string; logo_url: string | null; header_sticky: boolean };
    navigation: { header: StorefrontLink[]; footer: StorefrontLink[] };
    announcement: string | null;
    footer: {
        about: string | null;
        contact_email: string | null;
        contact_phone: string | null;
        whatsapp_number: string | null;
        social: Partial<Record<'instagram' | 'facebook' | 'tiktok', string>>;
    };
    locales: StorefrontLocale[];
    default_locale: string;
    strings: Record<string, string>;
    locale: StorefrontLocale;
    alternates: Array<{ code: string; url: string; is_default: boolean }>;
    currency: StorefrontCurrency | null;
    currencies: StorefrontCurrency[];
    urls: {
        home: string;
        blog: string;
        currency: string;
        account: string;
    };
    customer: { name: string } | null;
    preview: StorefrontPreviewContext | null;
};

export type StorefrontImage = { url: string; alt: string };

export type StorefrontPrice = {
    amount: string;
    currency: string;
    varies?: boolean;
};

export type StorefrontSeo = {
    title: string | null;
    description: string | null;
    og_title: string | null;
    og_description: string | null;
    image: string | null;
    canonical_url: string | null;
    noindex: boolean;
    nofollow: boolean;
};

export type ArticleCard = {
    id: number;
    slug: string;
    title: string;
    summary: string | null;
    type: { value: string; label: string };
    is_featured: boolean;
    has_video: boolean;
    published_at: string | null;
    url: string;
    image: StorefrontImage | null;
    category: { slug: string; name: string; url: string } | null;
    tags: Array<{ slug: string; name: string; url: string }>;
};

export type ArticleDetail = ArticleCard & {
    body: string | null;
    video_embed_url: string | null;
    images: StorefrontImage[];
    seo: StorefrontSeo;
};

export type StorefrontPaginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from?: number | null;
    to?: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type BuilderSection = {
    id: string;
    type: string;
    visibility: { desktop: boolean; mobile: boolean };
    settings: Record<string, any>;
    data: Record<string, any>;
};

export type TemplateSlot = {
    key: string;
    position: string;
    visible: boolean;
    settings: Record<string, any>;
};

export type RenderedTemplate = {
    key: string;
    settings: Record<string, any>;
    slots: TemplateSlot[];
    positions: Record<string, string>;
    sections_above: BuilderSection[];
    sections_below: BuilderSection[];
};

export type StorefrontPageItem = {
    id: number;
    slug: string;
    title: string;
    summary: string | null;
    is_homepage: boolean;
    seo: StorefrontSeo;
};

export type ArticleListingFilters = {
    q: string;
    category: string | null;
    tag: string | null;
    type: string | null;
};
