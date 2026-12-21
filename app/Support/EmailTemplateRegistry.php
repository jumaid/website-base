<?php

namespace App\Support;

/**
 * The transactional emails the system sends (§3.6): one entry per template key with its audience, the placeholders
 * it understands and the default English subject/body. Add a new email here; `EmailTemplateService` creates the
 * database row from these defaults the first time it is needed.
 *
 * Placeholders are written `{{ name }}`. Text placeholders are HTML-escaped when rendered; block placeholders
 * (listed in BLOCK_PLACEHOLDERS) insert system-generated HTML such as the items table or a button.
 */
class EmailTemplateRegistry
{
    public const string MARKETING_MESSAGE = 'marketing_message';

    public const string STAFF_ALERT = 'staff_alert';

    public const string PASSWORD_RESET = 'password_reset';

    /** Templates that are always sent (cannot be switched off), because accounts depend on them. */
    public const array ALWAYS_ENABLED = [self::PASSWORD_RESET];

    /** Placeholders replaced with system-generated HTML rather than escaped text. */
    public const array BLOCK_PLACEHOLDERS = ['reset_button', 'action_button', 'message_block'];

    /**
     * @return array<string, array{name: string, description: string, audience: 'customer'|'staff'|'account', placeholders: array<string, string>, subject: string, body: string}>
     */
    public static function all(): array
    {
        return [
            self::MARKETING_MESSAGE => [
                'name' => 'Marketing message',
                'description' => 'Promotional emails sent from Marketing → Campaigns or Customer segments. Only goes to people who allow marketing, and always carries an unsubscribe link.',
                'audience' => 'customer',
                'placeholders' => [
                    'customer_name' => 'Customer name',
                    'subject' => 'The message subject staff wrote',
                    'message_block' => 'The message text staff wrote',
                    'action_button' => 'Button to the message link (empty when there is none)',
                    'unsubscribe_url' => 'Unsubscribe link (plain URL)',
                    'business_name' => 'Your business name',
                ],
                'subject' => '{{ subject }}',
                'body' => '<p>Hi {{ customer_name }},</p>'
                    .'<p>{{ message_block }}</p>'
                    .'<p>{{ action_button }}</p>'
                    .'<p style="color:#6b7280;font-size:12px">You are receiving this because you are on the {{ business_name }} mailing list. <a href="{{ unsubscribe_url }}">Unsubscribe</a></p>',
            ],
            self::STAFF_ALERT => [
                'name' => 'Staff notification',
                'description' => 'Email version of staff notifications (failed jobs, …). Staff choose which ones they get by email in their notification settings.',
                'audience' => 'staff',
                'placeholders' => [
                    'title' => 'Notification title, e.g. "Background job failed"',
                    'message' => 'Notification text',
                    'action_url' => 'Link to the related record (plain URL)',
                    'action_button' => 'Button linking to the related record',
                    'business_name' => 'Your business name',
                ],
                'subject' => '{{ title }}',
                'body' => '<p>{{ message }}</p>'
                    .'<p>{{ action_button }}</p>'
                    .'<p style="color:#6b7280;font-size:12px">You can change which notifications you receive by email in your notification settings.</p>',
            ],
            self::PASSWORD_RESET => [
                'name' => 'Password reset',
                'description' => 'Sent when someone asks to reset their password.',
                'audience' => 'account',
                'placeholders' => [
                    'user_name' => 'Name on the account',
                    'reset_url' => 'Password reset link (plain URL)',
                    'reset_button' => 'Button linking to the reset page',
                    'expires_in_minutes' => 'Minutes before the link expires',
                    'business_name' => 'Your business name',
                ],
                'subject' => 'Reset your {{ business_name }} password',
                'body' => '<p>Hi {{ user_name }},</p>'
                    .'<p>We received a request to reset your password. Use the button below to choose a new one. The link expires in {{ expires_in_minutes }} minutes.</p>'
                    .'<p>{{ reset_button }}</p>'
                    .'<p>If you did not ask for this, you can ignore this email.</p>',
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, audience: 'customer'|'staff'|'account', placeholders: array<string, string>, subject: string, body: string}|null
     */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
