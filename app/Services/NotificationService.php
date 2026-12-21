<?php

namespace App\Services;

use App\Mail\TemplatedEmail;
use App\Models\Customer;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Support\EmailBlocks;
use App\Support\EmailTemplateRegistry;
use App\Support\NotificationTypeRegistry;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use NotificationChannels\WebPush\WebPushChannel;

/**
 * Sends notifications (NTF-001…005): the single entry point domain services use. It picks each recipient's channels
 * from their preferences (`NotificationPreferenceService`) and queues one `AppNotification` per recipient.
 *
 * - Staff: always stored for the in-app centre, plus push and/or email if they chose them. Emails use the editable
 *   `staff_alert` template unless a dedicated template is passed.
 * - Customers: `pushToCustomerRecord()` for push (to their account, or for guests to the browsers subscribed on their
 *   record) and `mailToCustomer()` for email, which respects the account's choices.
 *
 * @phpstan-type EmailOverride array{template: string, variables: array<string, string>}
 */
class NotificationService
{
    public function __construct(
        private readonly NotificationPreferenceService $preferences,
        private readonly EmailTemplateService $templates,
    ) {}

    /**
     * @param  string  $subjectKey  Identifies the record the notification is about (e.g. `customer:12`); used as
     *                              the push tag and for de-duplicating reminders.
     * @param  EmailOverride|null  $email  Send this template instead of the generic staff alert.
     * @return int Number of staff notified.
     */
    public function notifyStaff(string $type, string $title, string $body, string $url, ?string $subjectKey = null, ?array $email = null): int
    {
        $recipients = $this->preferences->staffRecipients($type);
        $mail = null;

        foreach ($recipients as $user) {
            $channels = ['database'];

            if ($this->preferences->enabled($user, $type, NotificationTypeRegistry::CHANNEL_PUSH) && $this->canPush($user)) {
                $channels[] = WebPushChannel::class;
            }

            if (filled($user->email) && $this->preferences->enabled($user, $type, NotificationTypeRegistry::CHANNEL_MAIL)) {
                $mail ??= $this->renderStaffEmail($title, $body, $url, $email) ?? false;

                if ($mail !== false) {
                    $channels[] = 'mail';
                }
            }

            $user->notify(new AppNotification($type, $title, $body, $url, $channels, $subjectKey, $mail ?: null));
        }

        return $recipients->count();
    }

    /**
     * Push to a customer: to their account when they have one (per its preferences), otherwise to the browsers that
     * subscribed on the customer record. Returns whether a push was queued.
     */
    public function pushToCustomerRecord(Customer $customer, string $type, string $title, string $body, string $url, string $subjectKey): bool
    {
        if ($customer->user_id !== null) {
            return $this->pushToCustomer($customer->user, $type, $title, $body, $url, $subjectKey);
        }

        if (blank(config('webpush.vapid.public_key')) || ! $customer->pushSubscriptions()->exists()) {
            return false;
        }

        $customer->notify(new AppNotification($type, $title, $body, $url, [WebPushChannel::class], $subjectKey));

        return true;
    }

    /**
     * Push a customer notification to the customer's account.
     * Guests (no account) and customers who turned push off for the type are skipped.
     */
    public function pushToCustomer(?User $user, string $type, string $title, string $body, string $url, string $subjectKey): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if (! $this->preferences->enabled($user, $type, NotificationTypeRegistry::CHANNEL_PUSH) || ! $this->canPush($user)) {
            return false;
        }

        $user->notify(new AppNotification($type, $title, $body, $url, [WebPushChannel::class], $subjectKey));

        return true;
    }

    /**
     * Queue a rendered customer email (e.g. a marketing message) when the account's email choice for the type
     * allows it (always for customers without an account). Returns whether it was queued.
     *
     * @param  array{subject: string, html: string, locale: string}  $rendered  From `EmailTemplateService::render()`.
     */
    public function mailToCustomer(?User $user, string $email, string $type, string $templateKey, array $rendered): bool
    {
        if (blank($email) || ($user !== null && ! $user->is_active) || ! $this->customerUserAllowsEmail($user, $type)) {
            return false;
        }

        Mail::to($email)->send(new TemplatedEmail($templateKey, $rendered['subject'], $rendered['html'], $rendered['locale']));

        return true;
    }

    /** Whether a customer email of the type may go out to this account (always for guests without one). */
    public function customerUserAllowsEmail(?User $user, string $type): bool
    {
        return $user === null || $this->preferences->enabled($user, $type, NotificationTypeRegistry::CHANNEL_MAIL);
    }

    /** Whether staff were already sent this type about this record since the given moment (reminder de-duplication). */
    public function alreadySent(string $type, string $subjectKey, CarbonInterface $since): bool
    {
        return DB::table('notifications')
            ->where('type', $type)
            ->where('data->subject_key', $subjectKey)
            ->where('created_at', '>=', $since)
            ->exists();
    }

    private function canPush(User $user): bool
    {
        return filled(config('webpush.vapid.public_key')) && $user->pushSubscriptions()->exists();
    }

    /**
     * @param  EmailOverride|null  $email
     * @return array{template: string, subject: string, html: string, locale: string}|null
     */
    private function renderStaffEmail(string $title, string $body, string $url, ?array $email): ?array
    {
        $template = $email['template'] ?? EmailTemplateRegistry::STAFF_ALERT;
        $variables = $email['variables'] ?? [
            'title' => $title,
            'message' => $body,
            'action_url' => $url,
            'action_button' => EmailBlocks::button($url, 'Open in '.config('app.name')),
        ];

        $rendered = $this->templates->render($template, null, $variables);

        return $rendered === null ? null : ['template' => $template] + $rendered;
    }
}
