<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string;
}>();

const form = useForm({});

function submit() {
    form.post(route('verification.send'));
}
</script>

<template>
    <Head title="Verifikasi Email — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-sidebar)] px-4 py-10 flex items-center justify-center">
        <div class="w-full max-w-[400px] rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-7 space-y-4">
            <h1 class="text-lg font-semibold text-[var(--text-primary)]">Verifikasi Email</h1>
            <p class="text-[12.5px] text-[var(--text-secondary)]">
                Silakan verifikasi alamat email Anda melalui tautan yang telah dikirimkan.
            </p>

            <div
                v-if="status === 'verification-link-sent'"
                class="rounded-md border border-[var(--in-border)] bg-[var(--in-bg)] px-3 py-2 text-[12.5px] text-[var(--in-fg)]"
            >
                Tautan verifikasi baru telah dikirim ke email Anda.
            </div>

            <form @submit.prevent="submit" class="space-y-3">
                <button type="submit" :disabled="form.processing" class="attio-btn-primary w-full min-h-[40px]">
                    Kirim Ulang Tautan Verifikasi
                </button>
                <div class="text-center">
                    <Link :href="route('logout')" method="post" as="button" class="text-[12.5px] text-[var(--link-fg)] hover:underline">
                        Keluar
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>
