<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    receipt: {
        number: number;
        status: string;
        total: string;
        lines: { name: string; quantity: number; amount: string }[];
    };
}>();
</script>

<template>
    <Head title="Order request" />
    <main>
        <h1>Order request #{{ receipt.number }}</h1>
        <p>Status: {{ receipt.status }}</p>
        <ul>
            <li v-for="(line, index) in receipt.lines" :key="index">
                {{ line.name }} × {{ line.quantity }} — {{ line.amount }}
            </li>
        </ul>
        <p>Total: {{ receipt.total }}</p>
    </main>
</template>
