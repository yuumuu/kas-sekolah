<script setup lang="ts">
import { Button, Card, Input } from '@/components/ui/kit';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    email: string;
    token: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Reset Kata Sandi — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-sidebar)] px-4 py-10 flex items-center justify-center">
        <Card class="w-full max-w-[400px] !p-3">
            <h1 class="text-lg font-semibold text-[var(--text-primary)]">Atur Ulang Kata Sandi</h1>
            <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                Buat kata sandi baru yang aman untuk akun Anda.
            </p>

            <form @submit.prevent="submit" class="mt-5 space-y-4">
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Email"
                    required
                    :error="form.errors.email"
                />

                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    password-toggle
                    label="Kata Sandi Baru"
                    required
                    :error="form.errors.password"
                />

                <Input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    password-toggle
                    label="Konfirmasi Kata Sandi"
                    required
                />

                <Button type="submit" variant="primary" size="lg" block :loading="form.processing">
                    Simpan Kata Sandi Baru
                </Button>
            </form>
        </Card>
    </div>
</template>
