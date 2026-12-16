<script setup lang="ts">
import { Button, Card, Input, UiAlert } from '@/components/ui/kit';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

function submit() {
    form.post(route('password.email'));
}
</script>

<template>
    <Head title="Lupa Kata Sandi — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-sidebar)] px-4 py-10 flex items-center justify-center">
        <Card class="w-full max-w-[400px] !p-3">
            <h1 class="text-lg font-semibold text-[var(--text-primary)]">Lupa Kata Sandi</h1>
            <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
            </p>

            <UiAlert v-if="status" variant="success" class="mt-4">
                {{ status }}
            </UiAlert>

            <form @submit.prevent="submit" class="mt-5 space-y-4">
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Alamat Email"
                    required
                    placeholder="nama@sekolah.sch.id"
                    :error="form.errors.email"
                />

                <Button type="submit" variant="primary" size="lg" block :loading="form.processing">
                    {{ form.processing ? 'Mengirim...' : 'Kirim Tautan Reset' }}
                </Button>
            </form>

            <div class="mt-4 text-center">
                <Link :href="route('login')" class="text-[12.5px] text-[var(--link-fg)] hover:underline">
                    Kembali ke halaman masuk
                </Link>
            </div>
        </Card>
    </div>
</template>
