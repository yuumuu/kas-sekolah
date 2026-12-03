<script setup lang="ts">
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
        <div class="w-full max-w-[400px] rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-7">
            <h1 class="text-lg font-semibold text-[var(--text-primary)]">Atur Ulang Kata Sandi</h1>
            <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                Buat kata sandi baru yang aman untuk akun Anda.
            </p>

            <form @submit.prevent="submit" class="mt-5 space-y-4">
                <div>
                    <label for="email" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Email</label>
                    <input id="email" v-model="form.email" type="email" required class="attio-input" />
                    <p v-if="form.errors.email" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Kata Sandi Baru</label>
                    <input id="password" v-model="form.password" type="password" required class="attio-input" />
                    <p v-if="form.errors.password" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Konfirmasi Kata Sandi</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" required class="attio-input" />
                </div>

                <button type="submit" :disabled="form.processing" class="attio-btn-primary w-full min-h-[40px]">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </div>
</template>
