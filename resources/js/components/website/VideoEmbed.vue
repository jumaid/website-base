<script setup lang="ts">
defineProps<{ src: string; title?: string }>();
</script>

<template>
    <div class="aspect-video overflow-hidden rounded-md bg-muted">
        <iframe
            :src="src"
            :title="title ?? 'Video'"
            class="size-full"
            loading="lazy"
            allow="
                accelerometer;
                autoplay;
                clipboard-write;
                encrypted-media;
                gyroscope;
                picture-in-picture;
            "
            allowfullscreen
        />
    </div>
</template>
