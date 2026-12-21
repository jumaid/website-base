# Reusable Items Registry

This file tracks important, project-specific reusable functions, components, and patterns.

Use this registry before adding new code. If an existing item fits, reuse it. If you add a new reusable item, add it to this file in the same PR/commit.

## Frontend Reusable Items (Vue + Inertia)

- `resources/js/lib/utils.ts`
    - `cn(...inputs)`: Tailwind-safe class composition (`clsx` + `tailwind-merge`).
    - `toUrl(href)`: Normalizes Inertia link href values to a URL string/path.

- `resources/js/lib/flashToast.ts`
    - `initializeFlashToast()`: Global bridge from Inertia flash payloads to `vue-sonner` toasts.

- `resources/js/lib/slug.ts`
    - `slugify(value)`: Shared client-side slug normalization helper for read-only slug fields + generate actions.

- `resources/js/lib/display.ts`
    - `formatDate(...)`, `formatDateTime(...)`, `formatNumber(...)`, `formatCurrency(...)`: Shared table/display formatting helpers for human-readable date/time, numeric, and monetary values.

- `resources/js/composables/useAppearance.ts`
    - `useAppearance()`: Reactive appearance state and updates (`light` / `dark` / `system`).
    - `initializeTheme()`: Boot-time theme setup + system preference listener.
    - `updateTheme(value)`: Applies dark class on `document.documentElement`.

- `resources/js/composables/useCurrentUrl.ts`
    - `useCurrentUrl()`: URL-aware helpers for active navigation state.
    - `isCurrentUrl(...)`, `isCurrentOrParentUrl(...)`, `whenCurrentUrl(...)`.

- `resources/js/composables/useAutoApplyFilters.ts`
    - `useAutoApplyFilters(source, callback, delay?)`: Watches filter state and auto-applies index filters with debounce.

- `resources/js/composables/useInitials.ts`
    - `getInitials(fullName?)`: Stable initials generation for user avatars/fallbacks.
    - `useInitials()`: composable wrapper for templates/components.

- `resources/js/composables/useTwoFactorAuth.ts`
    - Centralized state/actions for 2FA setup data:
        - `fetchSetupData()`, `fetchQrCode()`, `fetchSetupKey()`, `fetchRecoveryCodes()`
        - `clearSetupData()`, `clearErrors()`, `clearTwoFactorAuthData()`

- `resources/js/components/Heading.vue`
    - Shared section header component with `default` and `small` variants.

- `resources/js/components/PasswordInput.vue`
    - Password field with built-in visibility toggle and exposed focus API.

- `resources/js/components/AlertError.vue`
    - Destructive alert for rendering deduplicated error lists.

- `resources/js/components/TextLink.vue`
    - Consistent styled Inertia link wrapper (`href`, `method`, `as`).

- `resources/js/components/UserInfo.vue`
    - Canonical user avatar/name/email display block for menus and profile snippets.

- `resources/js/components/AppearanceTabs.vue`
    - Reusable light/dark/system selector powered by `useAppearance()`.

- `resources/js/components/forms/TranslationTabs.vue`
    - Reusable language-tab wrapper for grouped multilingual form fields.

- `resources/js/components/forms/LiveSearchSelect.vue`
    - Reusable live-searchable dropdown for database-backed model selections (customers, segments, categories, etc.) in forms and filters.

- `resources/js/components/forms/FileUploadField.vue`
    - Reusable file picker field with centralized upload input behavior.

- `resources/js/components/forms/MediaImageGallery.vue`
    - Reusable multi-image upload/list manager for models with multiple images.

- `resources/js/components/NavMain.vue`
    - Shared sidebar navigation renderer supporting flat links and expandable grouped sections.

- `resources/js/components/modals/ModalForm.vue`
    - Reusable create/edit modal shell with save/close footer actions and unsaved-changes guard.

- `resources/js/components/management/TaxCodeFormModal.vue`
    - Shared create/edit tax-code modal used by tax index and details pages.

- `resources/js/components/management/CurrencyFormModal.vue`
    - Shared create/edit currency modal used by currency index and details pages.

- `resources/js/components/management/ExchangeRateFormModal.vue`
    - Shared create/edit exchange-rate modal used by currency index and exchange-rate details pages.

- `resources/js/components/management/UserFormModal.vue`
    - Shared create/edit user modal used by users index and details pages.

- `resources/js/components/management/RolePermissionsFormModal.vue`
    - Shared role-permissions edit modal used by roles index and details pages.

- `resources/js/components/management/cms/PageFormModal.vue`
    - Shared multilingual CMS page create/edit modal used by CMS page index and details pages.

- `resources/js/components/management/cms/ArticleFormModal.vue`
    - Shared article (blog/tutorial/video/story) create/edit modal with type, category, tags, video URL, featured flag, publishing status and translations; used by article index and details pages.

- `resources/js/components/management/cms/ContentTaxonomyFormModal.vue`
    - Shared multilingual create/edit modal for content categories and tags (`taxonomy` prop).

- `resources/js/components/management/cms/NavigationItemFormModal.vue`
    - Shared create/edit modal for storefront header/footer menu links (page, blog or custom URL targets).

- `resources/js/components/management/cms/ContentStatusFields.vue`
    - Status select + publish-at field for the CMS draft → review → scheduled → published workflow; hides statuses the item can't reach or the user can't approve.

- `resources/js/components/management/cms/ContentStatusBadge.vue`
    - Badge for a CMS content status.

- `resources/js/components/management/cms/ContentImagesSection.vue`
    - Show-page images card for CMS pages/articles (upload, set featured, delete) on top of `MediaImageGallery`.

- `resources/js/components/management/cms/AutoTranslateButton.vue`
    - "Auto-translate from <default locale>" button that calls `cms.translate` (Google Translate via `TranslationService`) and emits the suggested field values.

- `resources/js/components/forms/TranslatableFieldsTabs.vue`
    - Language tabs rendering any set of translatable fields (input/textarea) over form translation rows, with per-locale validation errors and the auto-translate button. Use for every multilingual admin form.

- `resources/js/components/forms/MultiSelectChips.vue`
    - Pick several database records (ids) via `LiveSearchSelect`, shown as removable chips (`v-model: number[]`).

- `resources/js/lib/translations.ts`
    - `buildTranslationRows(...)`, `defaultTranslationValue(...)`, `languagesOrDefault(...)`: helpers to build and read per-locale form rows.

- `resources/js/types/cms.ts`
    - Shared TS types for CMS/storefront screens (`Paginated<T>`, `SelectOption`, `CmsFormProps`, `ContentItem`, `ArticleItem`, …).

- `resources/js/components/management/WorkflowStatusBadge.vue`
    - Badge from a payload's `status_label` + `status_tone` (enum `label()` / `tone()`); used by newsletter subscribers and marketing screens.

- `resources/js/components/management/NewsletterSubscriberFormModal.vue`
    - Add/edit an address on the email marketing list (name, language, subscribed/unsubscribed) on `management/NewsletterSubscribers/Index.vue`.

- `resources/js/components/website/blocks/NewsletterBlock.vue`
    - Builder "Newsletter signup" block (honeypot field, posts to `website.newsletter.subscribe`).

- `resources/js/pages/management/WebsiteData/Edit.vue`
    - Shared reusable website metadata editor page for public-facing entities (SEO, Open Graph, robots, publish state, localized page content).

- `resources/js/components/management/CustomerFormModal.vue`
    - Shared create/edit customer modal used by customer index and details pages.

- `resources/js/components/management/CustomerAddressFormModal.vue`
    - Shared add-address modal for customer details workflows.

- `resources/js/components/ShowPageHeader.vue`
    - Reusable show/details page header with back-arrow on the left, title/description in the center, and an optional `RowActionsDropdown` (edit, delete, etc.) on the right.

- `resources/js/components/RowActionsDropdown.vue`
    - Reusable, accessible row action menu for list tables with icon + text actions (mobile-friendly trigger).

- `resources/js/components/notifications/NotificationPreferencesForm.vue`
    - Per-type Push / Email checkbox table that saves notification preferences (`preferences[type][push|mail]`); used by the admin profile and the storefront account (labels and type names passed in for translation).

- `resources/js/components/notifications/PushDeviceCard.vue`
    - "This device" card: turn Web Push on/off for the current browser and offer "Install app" (PWA), with the iPhone Add-to-Home-Screen hint. Pass `subscribe-url` (and `hint`) to save the subscription elsewhere.

- `resources/js/components/notifications/NotificationBell.vue`
    - Admin header bell: unread count + latest items from the shared `notificationBell` prop, polled every minute.

- `resources/js/composables/usePushNotifications.ts`
    - Web Push state/subscribe/unsubscribe against the `push-subscriptions` routes (or `{ subscribeUrl }`, remembered per URL on the device), plus `registerServiceWorker()` (called in `app.ts`) and `isStandalone()`.

- `resources/js/composables/usePwaInstall.ts`
    - Captures `beforeinstallprompt` and exposes `canInstall` / `install()` for the PWA install button.

- `resources/js/components/TablePagination.vue`
    - Reusable previous/next pagination footer for paginated index/details lists with Inertia state/scroll preservation.

- `resources/js/components/modals/ConfirmationModal.vue`
    - Reusable in-page confirmation dialog for delete/destructive/confirm flows.

- `resources/js/components/ManageTwoFactor.vue`
    - Reusable 2FA management section (enable/disable flow + setup modal + recovery codes).

- `resources/js/layouts/AppLayout.vue`
    - Default app shell wrapper for authenticated pages.

- `resources/js/layouts/WebsiteLayout.vue`
    - Public storefront shell: preview banner, announcement bar, `SiteHeader`, `SiteFooter`; sets `<html lang/dir>` from the storefront locale.

- `resources/js/layouts/management/profile/Layout.vue`
    - Shared profile settings shell with sidebar tabs + nested page slot.

- `resources/js/app.ts`
    - Global cross-cutting setup:
        - Central layout resolution by page prefix (`auth/*`, `management/profile/*`, `website/*`, default); `management/WebsiteBuilder/Editor` is full-screen (no layout)
        - Global `v-focus` directive
        - Theme + flash initialization

- `resources/js/components/forms/RichTextEditor.vue`
    - Tiptap rich-text editor (`v-model` HTML, `rtl` prop). Output is sanitised server-side by `App\Support\RichText`. `TranslatableFieldsTabs` uses it for `type: 'richtext'` fields.

- `resources/js/components/management/media/MediaPickerModal.vue` / `MediaPickerField.vue`
    - Media library picker (search, load more, upload) and a field wrapper (`v-model` `PickedImage | null`, optional alt input). Use for any "choose an image" setting.

- `resources/js/components/management/storefront/StorefrontSettingsForm.vue`
    - Global storefront settings form (logo, sticky header, announcement, footer, contact links). Used by the settings page and the builder's global-sections panel.

- `resources/js/components/management/EmailTemplateFormModal.vue`
    - Edit a transactional email's subject/body per language (rich text, auto-translate, placeholder chips). Used by the email template show page.

- `resources/js/lib/websiteBuilder.ts`
    - Builder layout types, `editableCopy()` (fixes empty PHP arrays), section duplication with new ids, `fieldVisible()` (`show_if`), `flattenTranslation()`/`applyFlatTranslation()` for auto-translate.

- `resources/js/composables/useStorefront.ts`
    - Storefront shell access: `shell`, `locale`, `isRtl`, `isPreview`, `localizeUrl()` (prefixes `@/routes/website/*` Wayfinder URLs with `/{locale}` for non-default languages; always wrap storefront route helpers with it), `t()` UI strings, `formatPrice()`, `formatDate()`.

- `resources/js/composables/usePreviewBridge.ts`
    - Builder ⇄ preview iframe `postMessage` protocol (`website-builder` / `website-preview`), live layout re-resolve and click-to-select (`usePreviewBridge()`, `usePreviewSelection()`).

- `resources/js/lib/storefront.ts`
    - `aspectClass()`, `gridColumnsClass()`, `contentWidthClass()`, `isExternalUrl()` for storefront blocks/templates; `privatePageSeo` (noindex/nofollow) for account pages.

- `resources/js/components/ui/**`
    - shadcn-vue / reka-ui primitives. Look here first, then add a missing primitive from `shadcn-vue`.

- `resources/js/components/website/**`
    - Storefront components: `SiteHeader`, `SiteFooter`, `SeoHead`, `SmartLink`, `VideoEmbed`, `StorefrontPagination`, `BuilderSections` (renders a resolved layout) and the builder blocks in `blocks/*` (registered in `blocks/index.ts`).

- `resources/js/components/management/website-builder/**`
    - Builder editor parts: section and slot lists, inspector, and `BuilderFieldsForm`/`BuilderFieldInput`, which render any `BuilderField` definition.

- `resources/js/components/management/marketing/*`
    - Campaign, campaign result, customer segment and marketing message modals, and `MarketingMessagesTable`.

- `resources/js/components/management/finance/ReportPeriodFilters.vue` / `ReportExportMenu.vue`
    - Report date range presets and the CSV/XLSX/PDF export menu. No report uses it yet.

- `resources/js/lib/actionErrors.ts`
    - `toastFirstError(errors)`: `onError` handler for router visits without a form (delete, confirm, issue) that shows the first validation error as a toast.

- `resources/js/lib/reports.ts`
    - Report types (`StatementColumn`, `StatementRow`, `ReportFilters`, `ReportPreset`), `reportExportFormats`, `statementColumnModes`, `reportQuery(filters)` (drops empty values, booleans → `1`) and `amountClass(value)` (negative amounts styling).

## Backend Reusable Items (Laravel)

- `app/Http/Requests/Management/ReportFilterRequest.php`
    - Base request for report filters; authorizes `<module>.view`, plus `<module>.export` when `format` is present. `period()`, `exportFormat()`, `filters()`. Subclasses set `$module` and add their own filters. No report uses it yet.

- `app/Support/Reports/*`
    - `ReportTable` (columns, rows, notes) → `ReportExporter::download($table, $format)` as CSV, XLSX (`XlsxWriter`) or PDF (dompdf). `ReportPeriod`: date range with `previous()`, `previousYear()`, `split()` and `presets()`. No report uses it yet. PDFs are English only: dompdf cannot shape RTL scripts.

- `database/seeders/StorefrontDemoSeeder.php` (+ `database/seeders/Storefront/*`)
    - Re-runnable demo storefront for local testing: services and work pages, blog, CMS pages, published homepage layout, header/footer menus, storefront settings and a `customer@example.com` / `password` account. Run with `php artisan db:seed --class=StorefrontDemoSeeder`.

- `database/seeders/Support/PlaceholderImage.php`
    - `PlaceholderImage::make($path, $caption, [$fromHex, $toHex])` writes a generated PNG to the public disk once and returns its path. Use it for seed/demo images instead of downloading files.

- `database/seeders/Support/SeedsWebsiteData.php`
    - Seeder trait: `seedWebsiteData($model, $title, $description, $socialImageUrl)` upserts a model's `WebsiteData` and its English translation.

- `app/Concerns/PasswordValidationRules.php`
    - Shared password validation methods:
        - `passwordRules()`
        - `currentPasswordRules()`

- `app/Support/NotificationTypeRegistry.php`
    - Every notification type: audience (staff/customer), permission, selectable channels (push/mail), defaults and locked channels. Add new types here.

- `app/Services/NotificationService.php`
    - The only way to send notifications: `notifyStaff()` (in-app + chosen push/email, `staff_alert` email template by default), `pushToCustomer()` (push to a customer user), `pushToCustomerRecord()` (push to a customer record, with or without an account), `mailToCustomer()` (a rendered customer email gated by the account's email choice, e.g. marketing), `customerUserAllowsEmail()`, `alreadySent()` (reminder de-duplication).

- `app/Services/NotificationPreferenceService.php`
    - Reads/saves per-user channel choices (`enabled()`, `settingsFor()`, `update()`, `staffRecipients()`); ties the promotions choice to marketing consent via `MarketingConsentService`.

- `app/Services/MarketingConsentService.php`
    - Marketing consent on an **opt-out** basis (MKT-006/008): `hasConsent(Customer)` (true until an opt-out is recorded), `setCustomerConsent()` (consent log + newsletter list in step), `subscribe()` / `unsubscribe()` (newsletter list + matching customers' consent), `findSubscriber()`, `subscriberForMarketing()` (the list entry a marketing email goes under, created for never-opted-out customers; null when they may not be emailed). Never write `customer_consents` marketing rows or change `newsletter_subscribers.status` directly. Marketing emails must include `NewsletterSubscriber::unsubscribeUrl()`.

- Marketing (MKT-001 → MKT-008)
    - `app/Services/MarketingCampaignService.php`: campaign create/update (CMP- numbers, platforms), `performance()` (manually entered results).
    - `app/Services/CustomerSegmentService.php`: segment rules → live `Customer` query (`query()`, `members()`), `normalise()`, `describe()` (plain-English summary).
    - `app/Services/MarketingMessageService.php` + `app/Jobs/SendMarketingMessage.php`: `queue()` a promotional email/push to a segment or everyone, `deliver()` (consent enforced, retry-safe recipient log), `audienceSize()`.
    - `app/Support/MarketingPayload.php`: Inertia payloads and form options for campaigns, segments and messages, plus `permissions()` (`can_send` = `marketing.approve`).
    - `app/Support/EmailBlocks::paragraphs()`: staff-written plain text as escaped email paragraphs (the `message_block` placeholder).

- `app/Notifications/AppNotification.php`
    - Single queued notification class (database, Web Push, mail via pre-rendered `TemplatedEmail`), retried with back-off.

- `app/Concerns/NotificationPreferenceRules.php`
    - Shared validation + `preferences()` accessor for the admin and storefront notification settings requests.

- `app/Concerns/ProfileValidationRules.php`
    - Shared profile rules:
        - `profileRules($userId)`
        - `nameRules()`
        - `emailRules($userId)`

- `app/Http/Requests/Management/PasswordUpdateRequest.php`
    - Request-level application of password validation traits.

- `app/Http/Requests/Management/ProfileUpdateRequest.php`
    - Profile validation + email normalization in `prepareForValidation()`.

- `app/Http/Requests/Management/CustomerUpsertRequest.php`
    - Centralized customer create/update validation with duplicate-detection checks and authorization.

- `app/Http/Requests/Management/ContentUpsertRequest.php`
    - Abstract base for multilingual CMS content requests (pages, articles): slug normalization, default-locale translation guarantees, status transition rules and `cms.approve` check for publishing/scheduling. `PageUpsertRequest` and `ArticleUpsertRequest` extend it.

- `app/Http/Requests/Management/CustomerAddressStoreRequest.php`
    - Centralized customer-address creation validation and authorization for customer details workflows.

- `app/Http/Requests/Management/TwoFactorAuthenticationRequest.php`
    - Reusable 2FA state handling via `InteractsWithTwoFactorState`.

- `app/Http/Middleware/HandleInertiaRequests.php`
    - Shared Inertia props (`auth.user`, roles, permissions, `name`, `sidebarOpen`).

- `app/Http/Middleware/HandleAppearance.php`
    - Shares appearance cookie value to views for SSR-consistent theming.

- `app/Http/Middleware/EnsureActiveUser.php`
    - Central active-user enforcement + safe logout/session invalidation.

- `app/Http/Middleware/EnsureBackendUser.php`
    - Central backend-only authorization gate.

- `app/Http/Controllers/Management/ProfileController.php`
    - Canonical profile-settings pattern: thin controller + form requests + Inertia flash toast.

- `app/Http/Controllers/Management/SecurityController.php`
    - Canonical security settings pattern with Fortify capability checks and flash toast.

- `app/Support/SlugGenerator.php`
    - `unique(value, modelClass, column?, ignoreKey?)`: Shared backend slug generator that normalizes slug format and appends `-N` suffixes for model-level uniqueness.

- `app/Http/Controllers/Management/WebsiteDataController.php`
    - Shared polymorphic management controller for website metadata editing for page and article records; register new public-facing models here.

- `app/Http/Requests/Management/WebsiteDataUpsertRequest.php`
    - Shared validation and default-locale guard for multilingual website metadata updates.

- `app/Models/WebsiteData.php` + `app/Models/WebsiteDataTranslation.php`
    - Shared polymorphic persistence layer for reusable website/page metadata and localized SEO fields.

- `app/Support/InvalidStatusTransitionException.php`
    - Shared domain exception factory for invalid entity status transitions.

- `app/Enums/ContentStatus.php` + `app/Models/Concerns/HasContentStatus.php`
    - CMS publishing workflow enum (`nextAllowed()`, `canTransitionTo()`, `requiresApproval()`) and model trait adding the status cast plus `publiclyVisible()` / `dueForPublishing()` scopes. Use `publiclyVisible()` for every storefront content query.

- `app/Services/ContentPublishingService.php`
    - Resolves status/published_at on save (validating transitions) and publishes due scheduled content (`cms:publish-scheduled`, scheduled every minute).

- `app/Services/TranslationService.php`
    - Google Cloud Translation wrapper toggled in business settings (`isEnabled()`, `translate(fields, source, target)`). `{{ placeholder }}` tokens are sent as `translate="no"` and restored untouched.

- `app/Support/Locales.php`
    - `defaultCode()` and `activeOptions()` for active website languages. Use instead of re-querying `languages`.

- `app/Support/TranslationSync.php`
    - `sync(relation, translations, fields)` upserts/prunes per-locale translation rows; `pick(...)` reads a translated value with default-locale fallback.

- `app/Support/CmsContentPayload.php`
    - Inertia payload builders for CMS admin screens (`formProps()`, `permissions()`, `content()`, `images()`, `websiteData()`).

- `app/Http/Controllers/Management/ContentImageController.php`
    - Polymorphic featured/gallery images for pages and articles (`cms.images.*` routes, `media_assets` with `is_primary`); upload or attach from the media library (`cms.images.attach`). `abilityFor(contentType)` gives the permission a content type needs.

- `app/Support/RichText.php`
    - `sanitize()` (allow-listed HTML, safe links), `fromPlainText()`, `toPlainText($html, $limit)`, `looksLikeHtml()`. Run every stored rich-text value through `sanitize()`.

- `app/Support/StorefrontCurrency.php` / `app/Support/StorefrontCache.php`
    - Visitor currency (`base()`, `options()`, `current()`, `set()`); versioned storefront cache (`remember()`, `flush()`).

- `app/Models/Concerns/FlushesStorefrontCache.php`
    - Add to any model whose data appears on the public site; bumps the storefront cache version on save/delete.

- `app/Models/Concerns/HasBuilderLayout.php`
    - Draft/published builder layout columns, casts and `layoutDueForPublishing` scope (pages, `StorefrontTemplate`).

- `app/Services/EmailTemplateService.php` + `app/Support/EmailTemplateRegistry.php`
    - Editable, multilingual transactional emails. Add a new email to the registry (key, audience, placeholders, default English copy); `render(key, locale, variables)` returns subject + layout-wrapped HTML in the recipient's language (fallback: default language, then built-in default), or null if switched off. Text placeholders are escaped; block placeholders (e.g. `message_block`, `*_button`) insert HTML from `App\Support\EmailBlocks`.

- `app/Mail/TemplatedEmail.php` + `resources/views/mail/templated.blade.php`
    - Queued mailable for rendered templates (sent after commit) and the shared RTL-aware email layout (logo, footer contact).

- `app/Support/DocumentNumber.php`
    - `DocumentNumber::next($entityType, $prefix)`: next number of a row-locked numbering sequence (e.g. `marketing_campaign` with `CMP` → CMP-000001).

- `App\Models\BusinessSetting::current()`
    - The settings row or unsaved defaults.

- `app/Services/WebsiteBuilderService.php`
    - Builder lifecycle: `saveDraft`, `publish` (version snapshot), `schedule`/`cancelSchedule`, `discardDraft`, `restore`, `publishDueLayouts`, `editableLayout`/`publishedLayout`.

- `app/Support/WebsiteBuilder/*`
    - `BlockRegistry` (section types), `TemplateRegistry` (blog and article templates), `BuilderField` (field definitions), `LayoutNormalizer` (validates and cleans stored layouts), `BuilderPayload` (editor props). A new block needs a `BlockRegistry` entry and a component in `components/website/blocks/index.ts`.

- `app/Services/Storefront/*`
    - Everything the public site renders: `StorefrontShell` (header/footer payload), `StorefrontLayoutRenderer`, `StorefrontTemplateData`, `StorefrontPreview`, `StorefrontArticlePresenter`/`StorefrontArticleListing`, `StorefrontNavigationPresenter`, `StorefrontSeo`, `StorefrontSitemap`.

- `app/Services/CustomerAccountService.php`
    - `customerForUser(User)`: the customer record behind a website login, linked or created when needed.

- `app/Services/SystemAlertService.php`
    - `jobFailed()`: tells administrators about a failed background job.

- `app/Services/MediaLibraryService.php`
    - Shared media library: `libraryQuery()`, `upload()`, `attachCopy()`, `updateDetails()`, `usage()`, `deleteFromLibrary()` (blocked while in use), `detach()`, `present()`.

- `app/Http/Middleware/HandleStorefrontRequests.php`
    - Resolves the storefront language (root URLs = default language, `{locale}` prefix otherwise; 404 for inactive locales, 301 from `/{default}/...` to the root URL), forgets the `locale` route parameter (controllers use `App::getLocale()`), sets the app locale and shares the storefront shell.

- `app/Support/StorefrontUrl.php`
    - `StorefrontUrl::route()` / `redirect()`: use instead of `route()` / `to_route()` for every storefront URL. Pass `locale` as a parameter; it picks `website.*` (root, default language) or `website.localized.*` (`/{locale}/...`). `baseName()` / `localizedName()` convert between the twin route names.

- `app/Support/Pagination.php` / `app/Support/StorageHelper.php`
    - `Pagination::storefront()` / `relativeUrl()` for storefront paginators; `StorageHelper::publicUrl()` for public-disk URLs.

- `app/Providers/FortifyServiceProvider.php`
    - Auth flow wiring and Inertia auth view mappings (login/register/reset/2FA pages).
    - `RoleRedirector::urlFor()` sends storefront customers to their account and staff to their portal after login/register; `LogoutResponse` honours a same-site `redirect_to` path.

- `app/Providers/AppServiceProvider.php`
    - Shared production defaults: immutable dates, destructive DB protection, strict password defaults.

## Reuse Rules for Contributors / AI Agents

Before implementing:

- Search this file and existing project code for a reusable match.
- Use existing starter-kit UI patterns first; if missing, check `shadcn-vue` before writing custom UI.
- Prefer extending/refining an existing reusable item over cloning logic.

When implementing:

- If logic/UI appears reusable across at least two places, extract into a shared component/composable/helper/trait/request.

After implementing:

- Update this file with any new reusable item and a one-line description.
- If an item is replaced/deprecated, update or remove its entry in the same change.

This registry is intentionally focused on high-impact reusable items, not every file in the repo.
