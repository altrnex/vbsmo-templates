<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    product: {
        id: number;
        name: string;
        description: string | null;
        image: string | null;
        price: string;
    };
}>();
const form = useForm({ quantity: 1 });
</script>

<template>
    <Head :title="product.name" />
    <main>
        <Link href="/shop">Shop</Link>
        <h1>{{ product.name }}</h1>
        <img v-if="product.image" :src="product.image" alt="" />
        <p>{{ product.description }}</p>
        <p>{{ product.price }}</p>
        <form @submit.prevent="form.post('/cart/' + product.id)">
            <label
                >Quantity
                <input
                    v-model.number="form.quantity"
                    type="number"
                    min="1"
                    max="999"
                    required
            /></label>
            <p v-if="form.errors.quantity">{{ form.errors.quantity }}</p>
            <button type="submit" :disabled="form.processing">Add to cart</button>
        </form>
    </main>
</template>
