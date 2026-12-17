<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    products: { id: number; name: string; slug: string; price: string }[];
}>();
</script>

<template>
    <Head title="Shop" />
    <main>
        <h1>Shop</h1>
        <Link href="/cart">Cart</Link>
        <article v-for="product in products" :key="product.id">
            <h2>
                <Link :href="'/shop/' + product.slug">{{ product.name }}</Link>
            </h2>
            <p>{{ product.price }}</p>
        </article>
        <p v-if="!products.length">No products available.</p>
    </main>
</template>
