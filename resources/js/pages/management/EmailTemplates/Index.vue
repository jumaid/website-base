<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import RowActionsDropdown from '@/components/RowActionsDropdown.vue';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAutoApplyFilters } from '@/composables/useAutoApplyFilters';
import { formatDateTime } from '@/lib/display';
import emailTemplates from '@/routes/email-templates';
import type { CmsLanguage, EmailTemplateRow } from '@/types';

const props = defineProps<{
    templates: EmailTemplateRow[];
    filters: { search: string; audience: string };
    languages: CmsLanguage[];
    can_manage: boolean;
}>();

const audienceLabels: Record<string, string> = {
    customer: 'Customer',
    staff: 'Staff',
    account: 'Account',
};

const filterForm = reactive({ ...props.filters });

useAutoApplyFilters(filterForm, () => {
    router.get(emailTemplates.index().url, filterForm, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Email templates', href: emailTemplates.index() },
        ],
    },
});
</script>

<template>
    <Head title="Email templates" />

    <div class="space-y-6 p-4">
        <Heading
            title="Email templates"
            description="Emails sent automatically for orders, payments and accounts. Edit the wording in each language; customers get them in the language they ordered in."
        />

        <div class="grid gap-4 md:grid-cols-4">
            <div class="grid gap-2 md:col-span-2">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="filterForm.search"
                    placeholder="Name or subject"
                />
            </div>
            <div class="grid gap-2">
                <Label for="audience">Sent to</Label>
                <select
                    id="audience"
                    v-model="filterForm.audience"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Everyone</option>
                    <option value="customer">Customers</option>
                    <option value="staff">Staff</option>
                    <option value="account">Account holders</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3">Email</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Subject</th>
                        <th class="hidden px-4 py-3 md:table-cell">
                            Languages
                        </th>
                        <th class="px-4 py-3">Status</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Updated</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="template in templates"
                        :key="template.key"
                        class="border-t align-top"
                    >
                        <td class="px-4 py-3">
                            <Link
                                :href="
                                    emailTemplates.show({
                                        templateKey: template.key,
                                    }).url
                                "
                                class="font-medium text-primary hover:underline"
                                >{{ template.name }}</Link
                            >
                            <p class="text-xs text-muted-foreground">
                                {{ audienceLabels[template.audience] }} ·
                                {{ template.description }}
                            </p>
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ template.subject ?? '—' }}
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <div class="flex flex-wrap gap-1">
                                <Badge
                                    v-for="language in languages"
                                    :key="language.code"
                                    :variant="
                                        template.translated_locales.includes(
                                            language.code,
                                        )
                                            ? 'secondary'
                                            : 'outline'
                                    "
                                    :class="
                                        template.translated_locales.includes(
                                            language.code,
                                        )
                                            ? ''
                                            : 'text-muted-foreground'
                                    "
                                    >{{ language.code }}</Badge
                                >
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    template.is_enabled
                                        ? 'secondary'
                                        : 'outline'
                                "
                                >{{ template.is_enabled ? 'On' : 'Off' }}</Badge
                            >
                        </td>
                        <td class="hidden px-4 py-3 lg:table-cell">
                            {{ formatDateTime(template.updated_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <RowActionsDropdown
                                    :items="[
                                        {
                                            key: 'view',
                                            label: 'View & edit',
                                            icon: Eye,
                                            href: emailTemplates.show({
                                                templateKey: template.key,
                                            }),
                                        },
                                    ]"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="templates.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No email templates match these filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
