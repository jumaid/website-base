<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';

const page = usePage();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-6 p-4">
        <Heading
            :title="`Welcome, ${page.props.auth.user?.name}`"
            description="Choose a section from the menu to get started."
        />
    </div>
</template>
