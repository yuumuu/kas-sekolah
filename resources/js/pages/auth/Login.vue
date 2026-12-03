<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-sidebar)] px-4 py-10 flex items-center justify-center">
        <div class="w-full max-w-[860px] grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
            <!-- Panel Informasi Sekolah (Gaya Attio tenang) -->
            <div class="hidden md:flex flex-col justify-between rounded-xl border border-[var(--border-default)] bg-[var(--bg-canvas)] p-7">
                <div>
                    <div class="flex items-center gap-2.5 mb-7">
                        <div class="w-8 h-8 rounded-md bg-[#266df0] text-white grid place-items-center font-bold text-xs">
                            KS
                        </div>
                        <div>
                            <div class="text-sm font-semibold text-[var(--text-primary)]">Buku Kas Sekolah</div>
                            <div class="text-[11.5px] text-[var(--text-muted)]">Sistem Pencatatan Kas &amp; OCR</div>
                        </div>
                    </div>
                    <h2 class="text-xl font-semibold tracking-tight leading-snug text-[var(--text-primary)]">
                        Pencatatan kas presisi, bukti rapi, laporan siap diperiksa.
                    </h2>
                    <p class="mt-2.5 text-[13px] text-[var(--text-secondary)]">
                        Foto kuitansi diubah menjadi draf pengeluaran yang wajib diperiksa bendahara sebelum masuk buku kas.
                    </p>
                </div>

                <div class="space-y-2 text-[12.5px] text-[var(--text-secondary)] pt-6 border-t border-[var(--border-subtle)]">
                    <div class="flex items-center gap-2">
                        <AppIcon name="wallet" :size="16" />
                        <span>Saldo awal &amp; berjalan konsisten per akun dan periode.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <AppIcon name="audit" :size="16" />
                        <span>Akses berbasis peran: Bendahara &amp; Pembaca hanya lihat.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <AppIcon name="lock" :size="16" />
                        <span>Registrasi publik dimatikan; akun dikelola bendahara.</span>
                    </div>
                </div>
            </div>

            <!-- Kartu Form Login (FR-AUTH-07: tanpa tautan daftar publik) -->
            <div class="rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-7 flex flex-col justify-center">
                <div class="flex items-center gap-2 md:hidden mb-5">
                    <div class="w-7 h-7 rounded-md bg-[#266df0] text-white grid place-items-center font-bold text-[11px]">
                        KS
                    </div>
                    <span class="text-sm font-semibold">Buku Kas Sekolah</span>
                </div>

                <h1 class="text-lg font-semibold text-[var(--text-primary)]">Masuk ke Ruang Kerja</h1>
                <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                    Gunakan email dan kata sandi yang didaftarkan oleh Bendahara Sekolah.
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
                            autocomplete="email"
                            required
                            autofocus
                            class="attio-input"
                            placeholder="nama@sekolah.sch.id"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-[12px] text-[var(--danger-fg)]" role="alert">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="password" class="block text-[12px] font-medium text-[var(--text-secondary)]">
                                Kata Sandi
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-[11.5px] font-medium text-[var(--link-fg)] hover:underline"
                            >
                                Lupa kata sandi?
                            </Link>
                        </div>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="attio-input"
                            placeholder="••••••••"
                        />
                        <p v-if="form.errors.password" class="mt-1 text-[12px] text-[var(--danger-fg)]" role="alert">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <label class="flex items-center gap-2 text-[12.5px] text-[var(--text-secondary)] cursor-pointer">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded border-[var(--border-strong)] accent-[#266df0]"
                        />
                        <span>Ingat sesi di perangkat ini</span>
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="attio-btn-primary w-full min-h-[40px]"
                    >
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </button>
                </form>

                <p class="mt-5 text-center text-[11.5px] text-[var(--text-muted)]">
                    Akun hanya dibuat oleh Bendahara Sekolah.
                </p>
            </div>
        </div>
    </div>
</template>
