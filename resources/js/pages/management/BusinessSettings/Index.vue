<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/business-settings';

type BusinessSettings = {
    name: string;
    logo_path: string | null;
    address_line_1: string | null;
    address_line_2: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    country_code: string;
    invoice_prefix: string;
    invoice_footer: string | null;
    timezone: string;
    date_format: string;
    number_format: string;
    default_currency_code: string;
    data_retention_policies: string | null;
    retain_data_indefinitely: boolean;
    tax_identification_number: string | null;
    google_translate_enabled: boolean;
    has_google_translate_api_key: boolean;
};

type BusinessSettingsForm = {
    name: string;
    logo_path: string;
    address_line_1: string;
    address_line_2: string;
    city: string;
    state: string;
    postal_code: string;
    country_code: string;
    invoice_prefix: string;
    invoice_footer: string;
    timezone: string;
    date_format: string;
    number_format: string;
    default_currency_code: string;
    data_retention_policies: string;
    retain_data_indefinitely: boolean;
    tax_identification_number: string;
    google_translate_enabled: boolean;
    google_translate_api_key: string;
    clear_google_translate_api_key: boolean;
};

const props = defineProps<{
    businessSettings: BusinessSettings;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Business settings',
                href: edit(),
            },
        ],
    },
});

// eslint-disable-next-line @typescript-eslint/no-unused-vars
const { has_google_translate_api_key, ...settingsFields } =
    props.businessSettings;

const form = useForm<BusinessSettingsForm>({
    ...settingsFields,
    logo_path: props.businessSettings.logo_path ?? '',
    address_line_1: props.businessSettings.address_line_1 ?? '',
    address_line_2: props.businessSettings.address_line_2 ?? '',
    city: props.businessSettings.city ?? '',
    state: props.businessSettings.state ?? '',
    postal_code: props.businessSettings.postal_code ?? '',
    invoice_footer: props.businessSettings.invoice_footer ?? '',
    data_retention_policies:
        props.businessSettings.data_retention_policies ?? '',
    tax_identification_number:
        props.businessSettings.tax_identification_number ?? '',
    google_translate_api_key: '',
    clear_google_translate_api_key: false,
});

const submit = () => {
    form.patch(update().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.google_translate_api_key = '';
            form.clear_google_translate_api_key = false;
        },
    });
};
</script>

<template>
    <Head title="Business settings" />

    <div class="space-y-6 p-4">
        <Heading
            title="Business settings"
            description="Company profile, invoicing, regional formats and data retention."
        />

        <div class="rounded-md border p-4">
            <form class="space-y-6" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="name">Business name</Label>
                        <Input id="name" v-model="form.name" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="logo_path">Logo path</Label>
                        <Input id="logo_path" v-model="form.logo_path" />
                        <InputError :message="form.errors.logo_path" />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="address_line_1">Address line 1</Label>
                        <Input
                            id="address_line_1"
                            v-model="form.address_line_1"
                        />
                        <InputError :message="form.errors.address_line_1" />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="address_line_2">Address line 2</Label>
                        <Input
                            id="address_line_2"
                            v-model="form.address_line_2"
                        />
                        <InputError :message="form.errors.address_line_2" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="city">City</Label>
                        <Input id="city" v-model="form.city" />
                        <InputError :message="form.errors.city" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="state">State</Label>
                        <Input id="state" v-model="form.state" />
                        <InputError :message="form.errors.state" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="postal_code">Postal code</Label>
                        <Input id="postal_code" v-model="form.postal_code" />
                        <InputError :message="form.errors.postal_code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="country_code">Country code</Label>
                        <Input
                            id="country_code"
                            v-model="form.country_code"
                            maxlength="2"
                        />
                        <InputError :message="form.errors.country_code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="invoice_prefix">Invoice prefix</Label>
                        <Input
                            id="invoice_prefix"
                            v-model="form.invoice_prefix"
                        />
                        <InputError :message="form.errors.invoice_prefix" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="default_currency_code"
                            >Default currency</Label
                        >
                        <Input
                            id="default_currency_code"
                            v-model="form.default_currency_code"
                            maxlength="3"
                        />
                        <InputError
                            :message="form.errors.default_currency_code"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="timezone">Timezone</Label>
                        <Input id="timezone" v-model="form.timezone" />
                        <InputError :message="form.errors.timezone" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="date_format">Date format</Label>
                        <Input id="date_format" v-model="form.date_format" />
                        <InputError :message="form.errors.date_format" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="number_format">Number format</Label>
                        <Input
                            id="number_format"
                            v-model="form.number_format"
                        />
                        <InputError :message="form.errors.number_format" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="tax_identification_number">
                            MIRA TIN
                        </Label>
                        <Input
                            id="tax_identification_number"
                            v-model="form.tax_identification_number"
                            placeholder="Taxpayer Identification Number"
                        />
                        <InputError
                            :message="form.errors.tax_identification_number"
                        />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="invoice_footer">Invoice footer</Label>
                        <textarea
                            id="invoice_footer"
                            v-model="form.invoice_footer"
                            rows="3"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="form.errors.invoice_footer" />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="data_retention_policies">
                            Data retention policies (JSON)
                        </Label>
                        <textarea
                            id="data_retention_policies"
                            v-model="form.data_retention_policies"
                            rows="6"
                            class="rounded-md border border-input bg-background px-3 py-2 font-mono text-xs"
                        />
                        <InputError
                            :message="form.errors.data_retention_policies"
                        />
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="form.retain_data_indefinitely"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        Retain data indefinitely
                    </label>
                </div>

                <div class="space-y-4 border-t pt-6">
                    <Heading
                        variant="small"
                        title="Website auto-translate"
                        description="Adds an Auto-translate button to multilingual content forms using the Google Cloud Translation API. Staff can review and edit every translation before saving."
                    />

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="form.google_translate_enabled"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        Enable Google Translate
                    </label>

                    <div class="grid gap-2 sm:max-w-md">
                        <Label for="google_translate_api_key">API key</Label>
                        <Input
                            id="google_translate_api_key"
                            v-model="form.google_translate_api_key"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                businessSettings.has_google_translate_api_key
                                    ? 'Saved — leave blank to keep the current key'
                                    : 'Paste your Google Cloud API key'
                            "
                        />
                        <InputError
                            :message="form.errors.google_translate_api_key"
                        />
                        <label
                            v-if="businessSettings.has_google_translate_api_key"
                            class="flex items-center gap-2 text-sm text-muted-foreground"
                        >
                            <input
                                v-model="form.clear_google_translate_api_key"
                                type="checkbox"
                                class="h-4 w-4"
                            />
                            Remove the saved API key
                        </label>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <Button :disabled="form.processing" type="submit"
                        >Save</Button
                    >
                </div>
            </form>
        </div>
    </div>
</template>
