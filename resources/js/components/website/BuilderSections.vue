<script setup lang="ts">
import BuilderItem from '@/components/website/BuilderItem.vue';
import { blockComponents } from '@/components/website/blocks';
import type { BuilderSection } from '@/types';

/** Renders builder sections with the same components on the live site and in the builder preview. */
defineProps<{ sections: BuilderSection[] }>();
</script>

<template>
    <div>
        <BuilderItem
            v-for="section in sections"
            :id="section.id"
            :key="section.id"
            :visibility="section.visibility"
        >
            <component
                :is="blockComponents[section.type]"
                v-if="blockComponents[section.type]"
                :section="section"
            />
        </BuilderItem>
    </div>
</template>
