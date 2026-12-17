<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';

defineProps<{
    lines: {
        id: number;
        name: string;
        quantity: number;
        available: boolean;
        amount: string | null;
    }[];
}>();
</script>

<template>
    <Head title="Cart" />
    <main>
        <h1>Cart</h1>
        <Link href="/shop">Continue shopping</Link>
        <article v-for="line in lines" :key="line.id">
            <p>{{ line.name }} × {{ line.quantity }} — {{ line.amount }}</p>
            <p v-if="!line.available">Unavailable</p>
            <button type="button" @click="router.delete('/cart/' + line.id)">
                Remove {{ line.name }}
            </button>
        </article>
        <p v-if="!lines.length">Your cart is empty.</p>
        <Link v-else-if="lines.every((line) => line.available)" href="/checkout"
            >Checkout</Link
        >
    </main>
</template>
