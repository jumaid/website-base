export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};

export type SelectOption = {
    value: number | string;
    label: string;
};

export type CmsLanguage = {
    code: string;
    name: string;
    native_name: string;
    is_rtl: boolean;
    is_default: boolean;
};

export type ContentStatus = 'draft' | 'review' | 'scheduled' | 'published';

export type ContentStatusOption = {
    value: ContentStatus;
    label: string;
};

export type CmsPermissions = {
    can_create: boolean;
    can_update: boolean;
    can_delete: boolean;
    can_approve: boolean;
};

/** Props shared by every multilingual CMS form (see `CmsContentPayload::formProps()`). */
export type CmsFormProps = {
    languages: CmsLanguage[];
    default_locale: string;
    status_options: ContentStatusOption[];
    auto_translate_enabled: boolean;
};

export type WebsiteDataState = {
    canonical_url: string | null;
    social_image_url: string | null;
    robots_noindex: boolean;
    robots_nofollow: boolean;
    is_published: boolean;
    published_at: string | null;
    translations: Array<{
        locale: string;
        page_title: string | null;
        meta_title: string | null;
        meta_description: string | null;
        og_title: string | null;
        og_description: string | null;
        excerpt: string | null;
    }>;
};

export type ContentTranslation = {
    locale: string;
    title: string;
    summary: string | null;
    body: string | null;
};

export type ContentImage = {
    id: number;
    image_url: string;
    alt: string | null;
    is_primary: boolean;
    sort_order: number;
};

export type ContentItem = {
    id: number;
    slug: string;
    title: string;
    summary: string | null;
    body: string | null;
    status: ContentStatus;
    status_label: string;
    allowed_statuses: ContentStatus[];
    published_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    website_data: WebsiteDataState | null;
    translations: ContentTranslation[];
    images?: ContentImage[];
    /** System pages (e.g. the homepage) cannot be deleted or unpublished. */
    is_system?: boolean;
    /** Whether the page has a website-builder layout (draft or published). */
    has_layout?: boolean;
};

export type ArticleType = 'article' | 'tutorial' | 'video' | 'story';

export type ArticleItem = ContentItem & {
    article_type: ArticleType;
    article_type_label: string;
    content_category_id: number | null;
    category: { id: number; name: string } | null;
    tags: Array<{ id: number; name: string }>;
    tag_ids: number[];
    video_url: string | null;
    is_featured: boolean;
};

export type ContentTaxonomy = 'categories' | 'tags';

export type ContentTaxonomyRow = {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    articles_count: number;
    translations: Array<{
        locale: string;
        name: string;
        description: string | null;
    }>;
};

export type NavigationMenu = 'header' | 'footer';

export type NavigationLinkType =
    | 'url'
    | 'page'
    | 'content_category'
    | 'articles';

export type NavigationItemRow = {
    id: number;
    menu: NavigationMenu;
    label: string;
    link_type: NavigationLinkType;
    link_type_label: string;
    url: string | null;
    linkable_id: number | null;
    linkable_label: string | null;
    sort_order: number;
    open_in_new_tab: boolean;
    is_active: boolean;
    translations: Array<{ locale: string; label: string }>;
};

export type NewsletterSubscriberRow = {
    id: number;
    email: string;
    name: string | null;
    locale: string | null;
    status: 'subscribed' | 'unsubscribed';
    status_label: string;
    status_tone: 'default' | 'secondary' | 'outline' | 'destructive';
    source: string | null;
    subscribed_at: string | null;
    unsubscribed_at: string | null;
    customer: { id: number; name: string } | null;
};

/** Media library item (see `MediaLibraryService::present()`). */
export type MediaLibraryItem = {
    id: number;
    url: string;
    alt: string | null;
    name: string | null;
    size: number | null;
    mime_type: string | null;
    created_at?: string | null;
};

/** An image chosen with `MediaPickerField` (builder image settings, storefront logo). */
export type PickedImage = { url: string; alt: string; media_id: number | null };

/** Storefront settings form values (`CmsContentPayload::storefrontSettings()`). */
export type StorefrontSettingsState = {
    announcement_enabled: boolean;
    logo_url: string | null;
    header_sticky: boolean;
    contact_email: string | null;
    contact_phone: string | null;
    whatsapp_number: string | null;
    instagram_url: string | null;
    facebook_url: string | null;
    tiktok_url: string | null;
    translations: Array<{ locale: string } & Record<string, string | null>>;
};

export type EmailTemplateAudience = 'customer' | 'staff' | 'account';

/** Row of the email templates index (`EmailTemplateController::index`). */
export type EmailTemplateRow = {
    key: string;
    name: string;
    description: string;
    audience: EmailTemplateAudience;
    is_enabled: boolean;
    subject: string | null;
    translated_locales: string[];
    updated_at: string | null;
};

/** Email template detail (`EmailTemplateController::payload`). */
export type EmailTemplateDetail = {
    key: string;
    name: string;
    description: string;
    audience: EmailTemplateAudience;
    is_enabled: boolean;
    always_enabled: boolean;
    placeholders: Array<{
        name: string;
        description: string;
        is_block: boolean;
    }>;
    translations: Array<{
        locale: string;
        subject: string | null;
        body: string | null;
    }>;
    updated_at: string | null;
};

export type EmailTemplatePreview = {
    subject: string;
    html: string;
    locale: string;
} | null;
