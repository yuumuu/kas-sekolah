<script setup lang="ts">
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
        <div class="w-full max-w-[400px] rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-7">
            <h1 class="text-lg font-semibold text-[var(--text-primary)]">Lupa Kata Sandi</h1>
            <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
            </p>

            <div
                v-if="status"
                class="mt-4 rounded-md border border-[var(--in-border)] bg-[var(--in-bg)] px-3 py-2 text-[12.5px] text-[var(--in-fg)]"
                role="status"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="mt-5 space-y-4">
                <div>
                    <label for="email" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                        Alamat Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autofocus
                        class="attio-input"
                        placeholder="nama@sekolah.sch.id"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-[12px] text-[var(--danger-fg)]" role="alert">
                        {{ form.errors.email }}
                    </p>
                </div>

                <button type="submit" :disabled="form.processing" class="attio-btn-primary w-full min-h-[40px]">
                    {{ form.processing ? 'Mengirim...' : 'Kirim Tautan Reset' }}
                </button>
            </form>

            <div class="mt-4 text-center">
                <Link :href="route('login')" class="text-[12.5px] text-[var(--link-fg)] hover:underline">
                    Kembali ke halaman masuk
                </Link>
            </div>
        </div>
    </div>
</template>
