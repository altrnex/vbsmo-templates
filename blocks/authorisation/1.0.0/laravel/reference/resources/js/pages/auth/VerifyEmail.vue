<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { send } from '@/routes/verification';

defineOptions({ layout: { title: 'Verify email', description: 'Check your inbox for your verification link.' } });
defineProps<{ status?: string }>();
</script>

<template>
    <Head title="Verify email" />
    <p v-if="status === 'verification-link-sent'">A new link has been sent.</p>
    <Form v-bind="send.form()" v-slot="{ processing }">
        <Button type="submit" :disabled="processing">Resend verification email</Button>
    </Form>
</template>
