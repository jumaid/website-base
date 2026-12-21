<?php

namespace App\Http\Controllers\Management;

use App\Enums\NewsletterSubscriberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Management\NewsletterSubscriberUpsertRequest;
use App\Models\Language;
use App\Models\NewsletterSubscriber;
use App\Services\MarketingConsentService;
use App\Support\DateValueFormatter;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Email marketing list (MKT-006, MKT-008): newsletter sign-ups and customers who opted in at checkout. Subscribing
 * and unsubscribing go through {@see MarketingConsentService} so the customer consent log stays in step.
 */
class NewsletterSubscriberController extends Controller
{
    public function __construct(private readonly MarketingConsentService $consents) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $subscribers = NewsletterSubscriber::query()
            ->with('customer:id,name')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('email', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->when(NewsletterSubscriberStatus::tryFrom($status) !== null, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString()
            ->through(fn (NewsletterSubscriber $subscriber): array => [
                'id' => $subscriber->id,
                'email' => $subscriber->email,
                'name' => $subscriber->name,
                'locale' => $subscriber->locale,
                'status' => $subscriber->status->value,
                'status_label' => $subscriber->status->label(),
                'status_tone' => $subscriber->status->tone(),
                'source' => $subscriber->source,
                'subscribed_at' => DateValueFormatter::toIso8601String($subscriber->subscribed_at),
                'unsubscribed_at' => DateValueFormatter::toIso8601String($subscriber->unsubscribed_at),
                'customer' => $subscriber->customer === null ? null : [
                    'id' => $subscriber->customer->id,
                    'name' => $subscriber->customer->name,
                ],
            ]);

        return Inertia::render('management/NewsletterSubscribers/Index', [
            'subscribers' => $subscribers,
            'filters' => ['search' => $search, 'status' => $status],
            'status_options' => NewsletterSubscriberStatus::options(),
            'language_options' => Language::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(['code', 'name'])
                ->map(fn (Language $language): array => ['value' => $language->code, 'label' => $language->name])->values(),
            'counts' => [
                'subscribed' => NewsletterSubscriber::query()->where('status', NewsletterSubscriberStatus::Subscribed)->count(),
                'unsubscribed' => NewsletterSubscriber::query()->where('status', NewsletterSubscriberStatus::Unsubscribed)->count(),
            ],
            'permissions' => [
                'can_create' => $request->user()?->can('marketing.create') ?? false,
                'can_update' => $request->user()?->can('marketing.update') ?? false,
                'can_delete' => $request->user()?->can('marketing.delete') ?? false,
            ],
        ]);
    }

    public function store(NewsletterSubscriberUpsertRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $subscriber = $this->consents->subscribe((string) $data['email'], $data['name'] ?? null, $data['locale'] ?? null, MarketingConsentService::SOURCE_STAFF);

        if ($data['status'] === NewsletterSubscriberStatus::Unsubscribed->value) {
            $this->consents->unsubscribe($subscriber, MarketingConsentService::SOURCE_STAFF);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber added.')]);

        return to_route('newsletter-subscribers.index');
    }

    public function update(NewsletterSubscriberUpsertRequest $request, NewsletterSubscriber $newsletterSubscriber): RedirectResponse
    {
        $data = $request->validated();
        $newsletterSubscriber->update(['name' => $data['name'] ?? null, 'locale' => $data['locale'] ?? null]);

        if ($data['status'] === NewsletterSubscriberStatus::Subscribed->value && ! $newsletterSubscriber->isSubscribed()) {
            $this->consents->subscribe((string) $newsletterSubscriber->email, $newsletterSubscriber->name, $newsletterSubscriber->locale, MarketingConsentService::SOURCE_STAFF);
        }

        if ($data['status'] === NewsletterSubscriberStatus::Unsubscribed->value && $newsletterSubscriber->isSubscribed()) {
            $this->consents->unsubscribe($newsletterSubscriber, MarketingConsentService::SOURCE_STAFF);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber updated.')]);

        return back();
    }

    public function destroy(NewsletterSubscriber $newsletterSubscriber): RedirectResponse
    {
        $newsletterSubscriber->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscriber removed.')]);

        return back();
    }
}
