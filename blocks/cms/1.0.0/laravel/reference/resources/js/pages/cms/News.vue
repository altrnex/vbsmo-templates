<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    posts: {
        data: { slug: string; title: string; excerpt: string | null }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();
</script>

<template>
    <Head title="News" />
    <main>
        <h1>News</h1>
        <article v-for="post in posts.data" :key="post.slug">
            <h2><Link :href="'/news/' + post.slug">{{ post.title }}</Link></h2>
            <p>{{ post.excerpt }}</p>
        </article>
        <Link v-if="posts.prev_page_url" :href="posts.prev_page_url"
            >Previous</Link
        >
        <Link v-if="posts.next_page_url" :href="posts.next_page_url">Next</Link>
    </main>
</template>
