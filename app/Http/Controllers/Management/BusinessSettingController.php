<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\BusinessSettingUpdateRequest;
use App\Models\BusinessSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BusinessSettingController extends Controller
{
    /**
     * Show business settings page.
     */
    public function edit(): Response
    {
        $businessSetting = BusinessSetting::query()->first();

        return Inertia::render('management/BusinessSettings/Index', [
            'businessSettings' => $this->toFormData($businessSetting),
        ]);
    }

    /**
     * Update business settings.
     */
    public function update(BusinessSettingUpdateRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $payload['data_retention_policies'] = blank($payload['data_retention_policies'] ?? null)
            ? null
            : json_decode((string) $payload['data_retention_policies'], true);

        $clearApiKey = (bool) ($payload['clear_google_translate_api_key'] ?? false);
        unset($payload['clear_google_translate_api_key']);

        if ($clearApiKey) {
            $payload['google_translate_api_key'] = null;
        } elseif (blank($payload['google_translate_api_key'] ?? null)) {
            unset($payload['google_translate_api_key']);
        }

        $businessSetting = BusinessSetting::query()->first();

        if ($businessSetting) {
            $businessSetting->update($payload);
        } else {
            BusinessSetting::query()->create($payload);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business settings updated.')]);

        return to_route('business-settings.edit');
    }

    /**
     * @return array<string, bool|int|string|null>
     */
    private function toFormData(?BusinessSetting $businessSetting): array
    {
        $defaults = [
            'name' => config('app.name'),
            'logo_path' => null,
            'address_line_1' => null,
            'address_line_2' => null,
            'city' => null,
            'state' => null,
            'postal_code' => null,
            'country_code' => 'MV',
            'invoice_prefix' => 'INV',
            'invoice_footer' => null,
            'timezone' => 'Indian/Maldives',
            'date_format' => 'Y-m-d',
            'number_format' => '1,234.56',
            'default_currency_code' => 'MVR',
            'data_retention_policies' => null,
            'retain_data_indefinitely' => true,
            'tax_identification_number' => null,
            'google_translate_enabled' => false,
            'has_google_translate_api_key' => false,
        ];

        if (! $businessSetting) {
            return $defaults;
        }

        $values = $businessSetting->only(array_diff(array_keys($defaults), ['has_google_translate_api_key']));

        $retentionPolicies = $values['data_retention_policies'] ?? null;

        return array_replace($defaults, [
            ...$values,
            'data_retention_policies' => is_string($retentionPolicies) ? $retentionPolicies : null,
            'has_google_translate_api_key' => filled($businessSetting->google_translate_api_key),
        ]);
    }
}
