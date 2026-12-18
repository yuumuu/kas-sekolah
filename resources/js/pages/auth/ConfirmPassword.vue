<script setup lang="ts">
import { Button, Card, Input } from '@/components/ui/kit';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

function submit() {
    form.post(route('password.confirm'), {
        onFinish: () => {
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Konfirmasi Kata Sandi — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-sidebar)] px-4 py-10 flex items-center justify-center">
        <Card class="w-full max-w-[400px] !p-3">
            <h1 class="text-lg font-semibold text-[var(--text-primary)]">Konfirmasi Kata Sandi</h1>
            <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                Ini adalah area aman aplikasi. Silakan konfirmasi kata sandi Anda sebelum melanjutkan.
            </p>

            <form class="mt-5 space-y-4" @submit.prevent="submit">
                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    password-toggle
                    label="Kata Sandi"
                    required
                    autocomplete="current-password"
                    :error="form.errors.password"
                />

                <Button type="submit" variant="primary" size="lg" block :loading="form.processing">
                    {{ form.processing ? 'Memverifikasi...' : 'Konfirmasi Kata Sandi' }}
                </Button>
            </form>
        </Card>
    </div>
</template>
