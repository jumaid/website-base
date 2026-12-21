<?php

use App\Http\Controllers\Management\ArticleController;
use App\Http\Controllers\Management\AuditLogController;
use App\Http\Controllers\Management\BusinessSettingController;
use App\Http\Controllers\Management\ContentImageController;
use App\Http\Controllers\Management\ContentTaxonomyController;
use App\Http\Controllers\Management\CurrencyController;
use App\Http\Controllers\Management\CustomerController;
use App\Http\Controllers\Management\CustomerSegmentController;
use App\Http\Controllers\Management\EmailTemplateController;
use App\Http\Controllers\Management\FailedJobController;
use App\Http\Controllers\Management\LanguageController;
use App\Http\Controllers\Management\MarketingCampaignController;
use App\Http\Controllers\Management\MarketingMessageController;
use App\Http\Controllers\Management\MediaLibraryController;
use App\Http\Controllers\Management\NavigationItemController;
use App\Http\Controllers\Management\NewsletterSubscriberController;
use App\Http\Controllers\Management\NotificationController;
use App\Http\Controllers\Management\NotificationSettingsController;
use App\Http\Controllers\Management\PageController;
use App\Http\Controllers\Management\ProfileController;
use App\Http\Controllers\Management\ReferenceDataController;
use App\Http\Controllers\Management\RoleController;
use App\Http\Controllers\Management\SecurityController;
use App\Http\Controllers\Management\StorefrontSettingController;
use App\Http\Controllers\Management\TaxCodeController;
use App\Http\Controllers\Management\TranslationController;
use App\Http\Controllers\Management\UserController;
use App\Http\Controllers\Management\WebsiteBuilderController;
use App\Http\Controllers\Management\WebsiteDataController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* `/management` itself: staff go to the dashboard, everyone else to the admin sign-in. */
Route::get('management', fn (Request $request): RedirectResponse => $request->user()?->is_backend_user
    ? to_route('dashboard')
    : to_route('login'))->name('management');

Route::middleware(['auth', 'active', 'backend'])
    ->prefix('management')
    ->group(function (): void {
        Route::inertia('dashboard', 'management/Dashboard')->name('dashboard');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');

        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('profile/security', [SecurityController::class, 'edit'])
            ->middleware(RequirePassword::class)
            ->name('security.edit');

        Route::put('profile/password', [SecurityController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('user-password.update');

        Route::inertia('profile/appearance', 'management/profile/Appearance')->name('appearance.edit');

        Route::get('profile/notifications', [NotificationSettingsController::class, 'edit'])->name('notification-settings.edit');
        Route::patch('profile/notifications', [NotificationSettingsController::class, 'update'])->name('notification-settings.update');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
        Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
        Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

        Route::get('failed-jobs', [FailedJobController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('failed-jobs.index');
        Route::post('failed-jobs/{uuid}/retry', [FailedJobController::class, 'retry'])
            ->middleware('permission:audit.view')
            ->name('failed-jobs.retry');
        Route::delete('failed-jobs/{uuid}', [FailedJobController::class, 'destroy'])
            ->middleware('permission:audit.view')
            ->name('failed-jobs.destroy');

        Route::get('business-settings', [BusinessSettingController::class, 'edit'])
            ->middleware('permission:settings.manage')
            ->name('business-settings.edit');

        Route::patch('business-settings', [BusinessSettingController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('business-settings.update');

        Route::get('taxes', [TaxCodeController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('taxes.index');

        Route::post('taxes', [TaxCodeController::class, 'store'])
            ->middleware('permission:settings.manage')
            ->name('taxes.store');

        Route::patch('taxes/{taxCode}', [TaxCodeController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('taxes.update');

        Route::get('taxes/{taxCode}', [TaxCodeController::class, 'show'])
            ->middleware('permission:settings.manage')
            ->name('taxes.show');

        Route::delete('taxes/{taxCode}', [TaxCodeController::class, 'destroy'])
            ->middleware('permission:settings.manage')
            ->name('taxes.destroy');

        Route::get('currencies', [CurrencyController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('currencies.index');

        Route::get('languages', [LanguageController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('languages.index');

        Route::post('languages', [LanguageController::class, 'store'])
            ->middleware('permission:settings.manage')
            ->name('languages.store');

        Route::patch('languages/{language}', [LanguageController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('languages.update');

        Route::delete('languages/{language}', [LanguageController::class, 'destroy'])
            ->middleware('permission:settings.manage')
            ->name('languages.destroy');

        Route::get('reference-data', [ReferenceDataController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('reference-data.index');

        Route::get('customers', [CustomerController::class, 'index'])
            ->middleware('permission:customers.view')
            ->name('customers.index');

        Route::post('customers', [CustomerController::class, 'store'])
            ->middleware('permission:customers.create')
            ->name('customers.store');

        Route::post('customers/{customer}/addresses', [CustomerController::class, 'storeAddress'])
            ->middleware('permission:customers.update')
            ->name('customers.addresses.store');

        Route::patch('customers/{customer}/addresses/{address}', [CustomerController::class, 'updateAddress'])
            ->middleware('permission:customers.update')
            ->name('customers.addresses.update');

        Route::delete('customers/{customer}/addresses/{address}', [CustomerController::class, 'destroyAddress'])
            ->middleware('permission:customers.update')
            ->name('customers.addresses.destroy');

        Route::patch('customers/{customer}', [CustomerController::class, 'update'])
            ->middleware('permission:customers.update')
            ->name('customers.update');

        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])
            ->middleware('permission:customers.delete')
            ->name('customers.destroy');

        Route::get('customers/{customer}', [CustomerController::class, 'show'])
            ->middleware('permission:customers.view')
            ->name('customers.show');

        /* Custom & bulk orders (CST-001 → CST-010). */
        /* Collaborations & maker management (COL-001 → COL-006). */
        Route::get('website-data/{entityType}/{entityId}', [WebsiteDataController::class, 'edit'])
            ->middleware('permission:cms.update')
            ->name('website-data.edit');

        Route::patch('website-data/{entityType}/{entityId}', [WebsiteDataController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('website-data.update');

        Route::get('cms/pages', [PageController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('cms.pages.index');

        Route::post('cms/pages', [PageController::class, 'store'])
            ->middleware('permission:cms.create')
            ->name('cms.pages.store');

        Route::get('cms/pages/{page}', [PageController::class, 'show'])
            ->middleware('permission:cms.view')
            ->name('cms.pages.show');

        Route::patch('cms/pages/{page}', [PageController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('cms.pages.update');

        Route::delete('cms/pages/{page}', [PageController::class, 'destroy'])
            ->middleware('permission:cms.delete')
            ->name('cms.pages.destroy');

        Route::get('cms/articles', [ArticleController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('cms.articles.index');

        Route::post('cms/articles', [ArticleController::class, 'store'])
            ->middleware('permission:cms.create')
            ->name('cms.articles.store');

        Route::get('cms/articles/{article}', [ArticleController::class, 'show'])
            ->middleware('permission:cms.view')
            ->name('cms.articles.show');

        Route::patch('cms/articles/{article}', [ArticleController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('cms.articles.update');

        Route::delete('cms/articles/{article}', [ArticleController::class, 'destroy'])
            ->middleware('permission:cms.delete')
            ->name('cms.articles.destroy');

        Route::post('cms/images/{contentType}/{contentId}', [ContentImageController::class, 'store'])
            ->whereIn('contentType', ['page', 'article'])
            ->whereNumber('contentId')
            ->middleware('permission:cms.update')
            ->name('cms.images.store');

        Route::post('cms/images/{contentType}/{contentId}/library', [ContentImageController::class, 'attach'])
            ->whereIn('contentType', ['page', 'article'])
            ->whereNumber('contentId')
            ->middleware('permission:cms.update')
            ->name('cms.images.attach');

        Route::patch('cms/images/{mediaAsset}/primary', [ContentImageController::class, 'setPrimary'])
            ->middleware('permission:cms.update')
            ->name('cms.images.primary');

        Route::delete('cms/images/{mediaAsset}', [ContentImageController::class, 'destroy'])
            ->middleware('permission:cms.update')
            ->name('cms.images.destroy');

        Route::get('cms/taxonomies/{taxonomy}', [ContentTaxonomyController::class, 'index'])
            ->whereIn('taxonomy', ['categories', 'tags'])
            ->middleware('permission:cms.view')
            ->name('cms.taxonomies.index');

        Route::post('cms/taxonomies/{taxonomy}', [ContentTaxonomyController::class, 'store'])
            ->whereIn('taxonomy', ['categories', 'tags'])
            ->middleware('permission:cms.create')
            ->name('cms.taxonomies.store');

        Route::patch('cms/taxonomies/{taxonomy}/{record}', [ContentTaxonomyController::class, 'update'])
            ->whereIn('taxonomy', ['categories', 'tags'])
            ->whereNumber('record')
            ->middleware('permission:cms.update')
            ->name('cms.taxonomies.update');

        Route::delete('cms/taxonomies/{taxonomy}/{record}', [ContentTaxonomyController::class, 'destroy'])
            ->whereIn('taxonomy', ['categories', 'tags'])
            ->whereNumber('record')
            ->middleware('permission:cms.delete')
            ->name('cms.taxonomies.destroy');

        Route::post('cms/translate', TranslationController::class)
            ->middleware(['permission:cms.create|cms.update', 'throttle:30,1'])
            ->name('cms.translate');

        Route::get('media', [MediaLibraryController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('media.index');

        Route::get('media/picker', [MediaLibraryController::class, 'picker'])
            ->middleware('permission:cms.view')
            ->name('media.picker');

        Route::post('media', [MediaLibraryController::class, 'store'])
            ->middleware('permission:cms.create|cms.update')
            ->name('media.store');

        Route::patch('media/{mediaAsset}', [MediaLibraryController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('media.update');

        Route::delete('media/{mediaAsset}', [MediaLibraryController::class, 'destroy'])
            ->middleware('permission:cms.delete')
            ->name('media.destroy');

        Route::get('website-builder/templates', [WebsiteBuilderController::class, 'templates'])
            ->middleware('permission:cms.view')
            ->name('website-builder.templates');

        Route::get('website-builder/homepage', [WebsiteBuilderController::class, 'homepage'])
            ->middleware('permission:cms.view')
            ->name('website-builder.homepage');

        Route::prefix('website-builder/{targetType}/{target}')
            ->whereIn('targetType', ['page', 'template'])
            ->where(['target' => '[a-z0-9_-]+'])
            ->name('website-builder.')
            ->group(function (): void {
                Route::get('/', [WebsiteBuilderController::class, 'edit'])
                    ->middleware('permission:cms.view')
                    ->name('edit');

                Route::get('preview', [WebsiteBuilderController::class, 'preview'])
                    ->middleware('permission:cms.view')
                    ->name('preview');

                Route::post('resolve', [WebsiteBuilderController::class, 'resolve'])
                    ->middleware(['permission:cms.view', 'throttle:120,1'])
                    ->name('resolve');

                Route::put('draft', [WebsiteBuilderController::class, 'saveDraft'])
                    ->middleware('permission:cms.update')
                    ->name('draft.save');

                Route::delete('draft', [WebsiteBuilderController::class, 'discard'])
                    ->middleware('permission:cms.update')
                    ->name('draft.discard');

                Route::post('publish', [WebsiteBuilderController::class, 'publish'])
                    ->middleware('permission:cms.approve')
                    ->name('publish');

                Route::post('schedule', [WebsiteBuilderController::class, 'schedule'])
                    ->middleware('permission:cms.approve')
                    ->name('schedule');

                Route::delete('schedule', [WebsiteBuilderController::class, 'cancelSchedule'])
                    ->middleware('permission:cms.approve')
                    ->name('schedule.cancel');

                Route::post('versions/{version}/restore', [WebsiteBuilderController::class, 'restore'])
                    ->middleware('permission:cms.update')
                    ->name('versions.restore');
            });

        Route::get('storefront/settings', [StorefrontSettingController::class, 'edit'])
            ->middleware('permission:cms.view')
            ->name('storefront.settings.edit');

        Route::patch('storefront/settings', [StorefrontSettingController::class, 'update'])
            ->middleware('permission:cms.manage')
            ->name('storefront.settings.update');

        Route::get('email-templates', [EmailTemplateController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('email-templates.index');

        Route::get('email-templates/{templateKey}', [EmailTemplateController::class, 'show'])
            ->middleware('permission:cms.view')
            ->name('email-templates.show');

        Route::patch('email-templates/{templateKey}', [EmailTemplateController::class, 'update'])
            ->middleware('permission:cms.manage')
            ->name('email-templates.update');

        Route::post('email-templates/{templateKey}/reset', [EmailTemplateController::class, 'reset'])
            ->middleware('permission:cms.manage')
            ->name('email-templates.reset');

        Route::post('email-templates/{templateKey}/test', [EmailTemplateController::class, 'sendTest'])
            ->middleware('permission:cms.manage')
            ->name('email-templates.test');

        Route::get('storefront/navigation', [NavigationItemController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('storefront.navigation.index');

        Route::post('storefront/navigation', [NavigationItemController::class, 'store'])
            ->middleware('permission:cms.create')
            ->name('storefront.navigation.store');

        Route::patch('storefront/navigation/{navigationItem}', [NavigationItemController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('storefront.navigation.update');

        Route::delete('storefront/navigation/{navigationItem}', [NavigationItemController::class, 'destroy'])
            ->middleware('permission:cms.delete')
            ->name('storefront.navigation.destroy');

        Route::get('newsletter-subscribers', [NewsletterSubscriberController::class, 'index'])
            ->middleware('permission:marketing.view')
            ->name('newsletter-subscribers.index');

        Route::post('newsletter-subscribers', [NewsletterSubscriberController::class, 'store'])
            ->middleware('permission:marketing.create')
            ->name('newsletter-subscribers.store');

        Route::patch('newsletter-subscribers/{newsletterSubscriber}', [NewsletterSubscriberController::class, 'update'])
            ->middleware('permission:marketing.update')
            ->name('newsletter-subscribers.update');

        Route::delete('newsletter-subscribers/{newsletterSubscriber}', [NewsletterSubscriberController::class, 'destroy'])
            ->middleware('permission:marketing.delete')
            ->name('newsletter-subscribers.destroy');

        Route::get('marketing-campaigns', [MarketingCampaignController::class, 'index'])
            ->middleware('permission:marketing.view')
            ->name('marketing-campaigns.index');

        Route::post('marketing-campaigns', [MarketingCampaignController::class, 'store'])
            ->middleware('permission:marketing.create')
            ->name('marketing-campaigns.store');

        Route::get('marketing-campaigns/{marketingCampaign}', [MarketingCampaignController::class, 'show'])
            ->middleware('permission:marketing.view')
            ->name('marketing-campaigns.show');

        Route::patch('marketing-campaigns/{marketingCampaign}', [MarketingCampaignController::class, 'update'])
            ->middleware('permission:marketing.update')
            ->name('marketing-campaigns.update');

        Route::delete('marketing-campaigns/{marketingCampaign}', [MarketingCampaignController::class, 'destroy'])
            ->middleware('permission:marketing.delete')
            ->name('marketing-campaigns.destroy');

        Route::post('marketing-campaigns/{marketingCampaign}/metrics', [MarketingCampaignController::class, 'storeMetric'])
            ->middleware('permission:marketing.update')
            ->name('marketing-campaigns.metrics.store');

        Route::patch('marketing-campaigns/{marketingCampaign}/metrics/{campaignMetric}', [MarketingCampaignController::class, 'updateMetric'])
            ->middleware('permission:marketing.update')
            ->name('marketing-campaigns.metrics.update');

        Route::delete('marketing-campaigns/{marketingCampaign}/metrics/{campaignMetric}', [MarketingCampaignController::class, 'destroyMetric'])
            ->middleware('permission:marketing.update')
            ->name('marketing-campaigns.metrics.destroy');

        Route::get('customer-segments', [CustomerSegmentController::class, 'index'])
            ->middleware('permission:marketing.view')
            ->name('customer-segments.index');

        Route::post('customer-segments', [CustomerSegmentController::class, 'store'])
            ->middleware('permission:marketing.create')
            ->name('customer-segments.store');

        Route::get('customer-segments/{customerSegment}', [CustomerSegmentController::class, 'show'])
            ->middleware('permission:marketing.view')
            ->name('customer-segments.show');

        Route::patch('customer-segments/{customerSegment}', [CustomerSegmentController::class, 'update'])
            ->middleware('permission:marketing.update')
            ->name('customer-segments.update');

        Route::delete('customer-segments/{customerSegment}', [CustomerSegmentController::class, 'destroy'])
            ->middleware('permission:marketing.delete')
            ->name('customer-segments.destroy');

        Route::get('marketing-messages', [MarketingMessageController::class, 'index'])
            ->middleware('permission:marketing.view')
            ->name('marketing-messages.index');

        Route::post('marketing-messages', [MarketingMessageController::class, 'store'])
            ->middleware('permission:marketing.approve')
            ->name('marketing-messages.store');

        Route::get('marketing-messages/{marketingMessage}', [MarketingMessageController::class, 'show'])
            ->middleware('permission:marketing.view')
            ->name('marketing-messages.show');

        Route::post('reference-data/{resource}', [ReferenceDataController::class, 'store'])
            ->middleware('permission:settings.manage')
            ->name('reference-data.store');

        Route::patch('reference-data/{resource}/{record}', [ReferenceDataController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('reference-data.update');

        Route::delete('reference-data/{resource}/{record}', [ReferenceDataController::class, 'destroy'])
            ->middleware('permission:settings.manage')
            ->name('reference-data.destroy');

        Route::post('currencies', [CurrencyController::class, 'store'])
            ->middleware('permission:settings.manage')
            ->name('currencies.store');

        Route::patch('currencies/{currency}', [CurrencyController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('currencies.update');

        Route::get('currencies/{currency}', [CurrencyController::class, 'show'])
            ->middleware('permission:settings.manage')
            ->name('currencies.show');

        Route::delete('currencies/{currency}', [CurrencyController::class, 'destroy'])
            ->middleware('permission:settings.manage')
            ->name('currencies.destroy');

        Route::post('exchange-rates', [CurrencyController::class, 'storeExchangeRate'])
            ->middleware('permission:settings.manage')
            ->name('exchange-rates.store');

        Route::patch('exchange-rates/{exchangeRate}', [CurrencyController::class, 'updateExchangeRate'])
            ->middleware('permission:settings.manage')
            ->name('exchange-rates.update');

        Route::get('exchange-rates/{exchangeRate}', [CurrencyController::class, 'showExchangeRate'])
            ->middleware('permission:settings.manage')
            ->name('exchange-rates.show');

        Route::delete('exchange-rates/{exchangeRate}', [CurrencyController::class, 'destroyExchangeRate'])
            ->middleware('permission:settings.manage')
            ->name('exchange-rates.destroy');

        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:identity.view')
            ->name('management.users.index');

        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:identity.create')
            ->name('management.users.store');

        Route::get('users/{user}', [UserController::class, 'show'])
            ->middleware('permission:identity.view')
            ->name('management.users.show');

        Route::patch('users/{user}', [UserController::class, 'update'])
            ->middleware('permission:identity.update')
            ->name('management.users.update');

        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:identity.delete')
            ->name('management.users.destroy');

        Route::patch('users/{user}/activation', [UserController::class, 'toggleActivation'])
            ->middleware('permission:identity.update')
            ->name('management.users.activation.toggle');

        Route::post('users/{user}/sessions/revoke', [UserController::class, 'revokeSessions'])
            ->middleware('permission:sessions.revoke')
            ->name('management.users.sessions.revoke');

        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.manage')
            ->name('management.roles.index');

        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.manage')
            ->name('management.roles.store');

        Route::get('roles/{role}', [RoleController::class, 'show'])
            ->middleware('permission:roles.manage')
            ->name('management.roles.show');

        Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
            ->middleware('permission:roles.manage')
            ->name('management.roles.permissions.update');

        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.manage')
            ->name('management.roles.destroy');

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('management.audit-logs.index');
    });
