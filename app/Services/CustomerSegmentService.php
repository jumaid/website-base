<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerSegment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

/**
 * Customer segments (MKT-005): rules on permitted profile attributes, turned into a live customer query.
 *
 * Rules (every one optional; customers must match all that are set):
 * - `customer_type` individual|business · `country` ISO code · `has_account` true/false
 * - `marketing_consent` any|consented|opted_out (default consented: a segment is for marketing)
 *
 * @phpstan-type SegmentRules array{customer_type: string|null, country: string|null, has_account: bool|null, marketing_consent: string}
 */
class CustomerSegmentService
{
    public const string CONSENT_ANY = 'any';

    public const string CONSENT_CONSENTED = 'consented';

    public const string CONSENT_OPTED_OUT = 'opted_out';

    /** @var list<string> */
    public const array CONSENT_OPTIONS = [self::CONSENT_ANY, self::CONSENT_CONSENTED, self::CONSENT_OPTED_OUT];

    /**
     * Fills in every rule key, casting values and dropping blanks, so stored rules have one shape.
     *
     * @param  array<string, mixed>  $rules
     * @return SegmentRules
     */
    public function normalise(array $rules): array
    {
        $consent = (string) ($rules['marketing_consent'] ?? self::CONSENT_CONSENTED);

        return [
            'customer_type' => filled($rules['customer_type'] ?? null) ? (string) $rules['customer_type'] : null,
            'country' => filled($rules['country'] ?? null) ? strtoupper((string) $rules['country']) : null,
            'has_account' => isset($rules['has_account']) && $rules['has_account'] !== '' ? filter_var($rules['has_account'], FILTER_VALIDATE_BOOL) : null,
            'marketing_consent' => in_array($consent, self::CONSENT_OPTIONS, true) ? $consent : self::CONSENT_CONSENTED,
        ];
    }

    /**
     * @return Builder<Customer>
     */
    public function members(CustomerSegment $segment): Builder
    {
        return $this->query($segment->rules);
    }

    /**
     * Customers matching the rules.
     *
     * @param  array<string, mixed>  $rules
     * @return Builder<Customer>
     */
    public function query(array $rules): Builder
    {
        $rules = $this->normalise($rules);

        return Customer::query()
            ->when($rules['customer_type'] !== null, fn (Builder $query) => $query->where('type', $rules['customer_type']))
            ->when($rules['country'] !== null, fn (Builder $query) => $query->where('country', $rules['country']))
            ->when($rules['has_account'] === true, fn (Builder $query) => $query->whereNotNull('user_id'))
            ->when($rules['has_account'] === false, fn (Builder $query) => $query->whereNull('user_id'))
            ->when($rules['marketing_consent'] !== self::CONSENT_ANY, fn (Builder $query) => $query->whereRaw(
                'coalesce((select customer_consents.consent_given from customer_consents where customer_consents.customer_id = customers.id and customer_consents.consent_type = ? order by customer_consents.id desc limit 1), 1) = ?',
                [MarketingConsentService::CONSENT_TYPE, $rules['marketing_consent'] === self::CONSENT_CONSENTED ? 1 : 0],
            ));
    }

    /**
     * Plain-English summary of the rules, one line per rule set.
     *
     * @param  array<string, mixed>  $rules
     * @return list<string>
     */
    public function describe(array $rules): array
    {
        $rules = $this->normalise($rules);
        $lines = [];

        if ($rules['customer_type'] !== null) {
            $lines[] = ucfirst($rules['customer_type']).' customers';
        }

        if ($rules['country'] !== null) {
            $lines[] = 'Country is '.$rules['country'];
        }

        if ($rules['has_account'] !== null) {
            $lines[] = $rules['has_account'] ? 'Has a website account' : 'Has no website account';
        }

        $lines[] = match ($rules['marketing_consent']) {
            self::CONSENT_CONSENTED => 'Allows marketing',
            self::CONSENT_OPTED_OUT => 'Opted out of marketing',
            default => 'Any marketing choice',
        };

        return $lines;
    }

    /**
     * Rules for the form, with every key present.
     *
     * @return SegmentRules
     */
    public function formRules(?CustomerSegment $segment): array
    {
        return $this->normalise(Arr::wrap($segment?->rules));
    }
}
