<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\NewsletterSubscribeRequest;
use App\Models\NewsletterSubscriber;
use App\Services\MarketingConsentService;
use App\Support\StorefrontUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Newsletter signup (builder block) and the unsubscribe page reached from the link in marketing emails
 * (MKT-006, MKT-008). Unsubscribing is a POST from the page so link scanners cannot opt people out.
 */
class NewsletterController extends Controller
{
    public function __construct(private readonly MarketingConsentService $consents) {}

    public function subscribe(NewsletterSubscribeRequest $request): RedirectResponse
    {
        if (blank($request->validated('website'))) {
            $this->consents->subscribe(
                (string) $request->validated('email'),
                $request->validated('name'),
                App::getLocale(),
                MarketingConsentService::SOURCE_NEWSLETTER,
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks for subscribing!', [], App::getLocale())]);

        return back();
    }

    public function show(string $token): Response
    {
        $subscriber = $this->find($token);

        return Inertia::render('website/Newsletter/Unsubscribe', [
            'subscriber' => [
                'email' => $this->mask((string) $subscriber->email),
                'subscribed' => $subscriber->isSubscribed(),
            ],
            'unsubscribe_url' => StorefrontUrl::route('website.newsletter.unsubscribe.store', ['locale' => App::getLocale(), 'token' => $token], false),
        ]);
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        $this->consents->unsubscribe($this->find($token), MarketingConsentService::SOURCE_UNSUBSCRIBE_LINK);

        return back();
    }

    private function find(string $token): NewsletterSubscriber
    {
        return NewsletterSubscriber::query()->where('unsubscribe_token', $token)->firstOrFail();
    }

    private function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 2).str_repeat('•', max(1, mb_strlen($name) - 2)).'@'.$domain;
    }
}
