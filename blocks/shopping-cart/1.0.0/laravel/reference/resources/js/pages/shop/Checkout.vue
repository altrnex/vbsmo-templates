<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    address: '',
    comment: '',
});
</script>

<template>
    <Head title="Checkout" />
    <main>
        <h1>Order request</h1>
        <Link href="/cart">Review cart</Link>
        <ul>
            <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
        </ul>
        <form @submit.prevent="form.post('/checkout')">
            <label
                >Name <input v-model="form.name" type="text" required
            /></label>
            <label
                >Email <input v-model="form.email" type="email" required
            /></label>
            <label
                >Phone <input v-model="form.phone" type="tel" required
            /></label>
            <label
                >Address <textarea v-model="form.address" required></textarea>
            </label>
            <label>Comment <textarea v-model="form.comment"></textarea></label>
            <button type="submit" :disabled="form.processing">Send order request</button>
        </form>
    </main>
</template>
