<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, RotateCcw, Send } from '@lucide/vue';
import { computed, ref } from 'vue';
import TranslationTabs from '@/components/forms/TranslationTabs.vue';
import EmailTemplateFormModal from '@/components/management/EmailTemplateFormModal.vue';
import ConfirmationModal from '@/components/modals/ConfirmationModal.vue';
import ShowPageHeader from '@/components/ShowPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { formatDateTime } from '@/lib/display';
import { languagesOrDefault } from '@/lib/translations';
import emailTemplates from '@/routes/email-templates';
import type {
    CmsFormProps,
    EmailTemplateDetail,
    EmailTemplatePreview,
} from '@/types';

const props = defineProps<
    CmsFormProps & {
        template: EmailTemplateDetail;
        previews: Record<string, EmailTemplatePreview>;
        can_manage: boolean;
    }
>();

const audienceLabels: Record<string, string> = {
    customer: 'Customers',
    staff: 'Staff who approve payments',
    account: 'Account holders',
};

const editOpen = ref(false);
const resetOpen = ref(false);
const previewLocale = ref(props.default_locale);
const languageOptions = computed(() => languagesOrDefault(props.languages));
const preview = computed(() => props.previews[previewLocale.value] ?? null);

const translatedLocales = computed(() =>
    props.template.translations.map((translation) => translation.locale),
);

const placeholderToken = (name: string) => `{{ ${name} }}`;

const sendTest = () => {
    router.post(
        emailTemplates.test({ templateKey: props.template.key }).url,
        { locale: previewLocale.value },
        { preserveScroll: true },
    );
};

const confirmReset = () => {
    router.post(
        emailTemplates.reset({ templateKey: props.template.key }).url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                resetOpen.value = false;
            },
        },
    );
};

const showActions = computed(() => [
    {
        key: 'edit',
        label: 'Edit',
        icon: Pencil,
        disabled: !props.can_manage,
        onSelect: () => {
            editOpen.value = true;
        },
    },
    {
        key: 'test',
        label: 'Send test to me',
        icon: Send,
        disabled: !props.can_manage,
        onSelect: sendTest,
    },
    {
        key: 'reset',
        label: 'Reset to default',
        icon: RotateCcw,
        destructive: true,
        disabled: !props.can_manage,
        onSelect: () => {
            resetOpen.value = true;
        },
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Email templates', href: emailTemplates.index() },
            { title: 'Email template', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="template.name" />

    <div class="space-y-6 p-4">
        <ShowPageHeader
            :title="template.name"
            :description="template.description"
            :back-href="emailTemplates.index()"
            :actions="showActions"
        />

        <section class="rounded-md border p-4">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <Badge
                            :variant="
                                template.is_enabled || template.always_enabled
                                    ? 'secondary'
                                    : 'outline'
                            "
                        >
                            {{
                                template.always_enabled
                                    ? 'Always sent'
                                    : template.is_enabled
                                      ? 'On'
                                      : 'Off'
                            }}
                        </Badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Sent to</dt>
                    <dd class="mt-1">
                        {{ audienceLabels[template.audience] }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Languages written</dt>
                    <dd class="mt-1 flex flex-wrap gap-1">
                        <Badge
                            v-for="language in languageOptions"
                            :key="language.code"
                            :variant="
                                translatedLocales.includes(language.code)
                                    ? 'secondary'
                                    : 'outline'
                            "
                            >{{ language.code }}</Badge
                        >
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Last updated</dt>
                    <dd class="mt-1">
                        {{ formatDateTime(template.updated_at) }}
                    </dd>
                </div>
            </dl>
        </section>

        <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
            <section class="space-y-3 rounded-md border p-4">
                <h2 class="text-sm font-semibold">Preview with sample data</h2>
                <TranslationTabs
                    v-model="previewLocale"
                    :languages="languageOptions"
                >
                    <template #default>
                        <div v-if="preview" class="space-y-3">
                            <p class="text-sm">
                                <span class="text-muted-foreground"
                                    >Subject:</span
                                >
                                {{ preview.subject }}
                            </p>
                            <p
                                v-if="
                                    !translatedLocales.includes(previewLocale)
                                "
                                class="text-xs text-muted-foreground"
                            >
                                Not written in this language yet. Customers get
                                the default language version shown here.
                            </p>
                            <iframe
                                :srcdoc="preview.html"
                                sandbox=""
                                title="Email preview"
                                class="h-[36rem] w-full rounded-md border bg-white"
                            />
                        </div>
                    </template>
                </TranslationTabs>
            </section>

            <section class="space-y-3 rounded-md border p-4">
                <h2 class="text-sm font-semibold">Placeholders</h2>
                <p class="text-xs text-muted-foreground">
                    Replaced with real values when the email is sent. Block
                    placeholders insert a table, list or button and work best on
                    a line of their own.
                </p>
                <dl class="space-y-2 text-sm">
                    <div
                        v-for="placeholder in template.placeholders"
                        :key="placeholder.name"
                    >
                        <dt class="font-mono text-xs">
                            <span v-text="placeholderToken(placeholder.name)" />
                            <Badge
                                v-if="placeholder.is_block"
                                variant="outline"
                                class="ml-1 text-[10px]"
                                >block</Badge
                            >
                        </dt>
                        <dd class="text-xs text-muted-foreground">
                            {{ placeholder.description }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>

    <EmailTemplateFormModal
        v-model:open="editOpen"
        :template="template"
        :languages="languages"
        :default-locale="default_locale"
        :auto-translate-enabled="auto_translate_enabled"
    />

    <ConfirmationModal
        :open="resetOpen"
        title="Reset to default"
        description="Replace this email's wording with the built-in default? Translations in other languages are removed."
        confirm-label="Reset"
        cancel-label="Cancel"
        variant="destructive"
        @update:open="resetOpen = $event"
        @confirm="confirmReset"
    />
</template>
