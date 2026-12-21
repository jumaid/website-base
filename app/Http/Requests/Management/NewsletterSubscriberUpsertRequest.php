<?php

namespace App\Http\Requests\Management;

use App\Enums\NewsletterSubscriberStatus;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staff adding an address to the marketing list or changing its name/status (MKT-006). Staff may only add people who
 * asked to be added; unsubscribing records the opt-out for the matching customers.
 */
class NewsletterSubscriberUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('marketing.create') ?? false;
        }

        return $this->user()?->can('marketing.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var NewsletterSubscriber|null $subscriber */
        $subscriber = $this->route('newsletterSubscriber');

        return [
            'email' => [
                Rule::requiredIf($subscriber === null),
                Rule::prohibitedIf($subscriber !== null),
                'string',
                'email',
                'max:255',
                Rule::unique(NewsletterSubscriber::class, 'email'),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'max:10', Rule::exists('languages', 'code')],
            'status' => ['required', Rule::enum(NewsletterSubscriberStatus::class)],
        ];
    }
}
