<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; body: string; cover: string | null }>();
</script>

<template>
    <Head :title="title" />
    <main>
        <article>
            <h1>{{ title }}</h1>
            <img v-if="cover" :src="cover" alt="" />
            <div v-html="body" />
        </article>
    </main>
</template>
