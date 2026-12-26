<script setup lang="ts">
import { Button, Card, Checkbox, Input, UiAlert } from '@/components/ui/kit';
import type { SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Lock, ShieldCheck, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const page = usePage<SharedData>();
const systemName = computed(() => page.props.appSettings?.system_name || page.props.name || 'Buku Kas Sekolah');
const schoolName = computed(() => page.props.schoolProfile?.name || systemName.value);
const schoolAddress = computed(() => page.props.schoolProfile?.address || '');
const schoolLogoUrl = computed(() =>
    page.props.schoolProfile?.logo_path ? `/storage/${page.props.schoolProfile.logo_path}` : null,
);
const shortCode = computed(() => (page.props.appSettings?.system_short_code || 'KS').slice(0, 3).toUpperCase());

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
    <Head :title="`Masuk · ${schoolName}`" />

    <div class="min-h-screen bg-[var(--bg-sidebar)] px-4 py-10 flex items-center justify-center">
        <div class="w-full max-w-[860px] grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
            <!-- Panel Informasi Sekolah (Gaya Attio tenang) -->
            <Card class="hidden md:flex flex-col justify-between !p-3">
                <div class="space-y-6">
                    <div class="flex items-center gap-2.5">
                        <img
                            v-if="schoolLogoUrl"
                            :src="schoolLogoUrl"
                            :alt="`Logo ${schoolName}`"
                            width="32"
                            height="32"
                            class="w-8 h-8 rounded-[var(--radius-sm)] object-contain bg-white border border-[var(--border-default)] p-0.5 shrink-0"
                        />
                        <div
                            v-else
                            class="w-8 h-8 rounded-[var(--radius-sm)] bg-[#266df0] text-white grid place-items-center font-bold text-xs shrink-0"
                        >
                            {{ shortCode }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-[var(--text-primary)] truncate">{{ schoolName }}</div>
                            <div class="text-[11.5px] text-[var(--text-muted)] truncate">{{ systemName }}</div>
                        </div>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight leading-snug text-[var(--text-primary)]">
                            Pencatatan kas presisi, bukti rapi, laporan siap diperiksa.
                        </h2>
                        <p class="mt-2.5 text-[13px] text-[var(--text-secondary)]">
                            Foto kuitansi diubah menjadi draf pengeluaran yang wajib diperiksa bendahara sebelum masuk buku kas.
                        </p>
                        <p v-if="schoolAddress" class="mt-2 text-[12px] text-[var(--text-muted)]">
                            {{ schoolAddress }}
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5 text-[12.5px] text-[var(--text-secondary)] pt-6 mt-6 border-t border-[var(--border-subtle)]">
                    <div class="flex items-center gap-2">
                        <Wallet class="w-4 h-4 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                        <span>Saldo awal &amp; berjalan konsisten per akun dan periode.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="w-4 h-4 text-[var(--success-fg)] shrink-0" aria-hidden="true" />
                        <span>Akses berbasis peran: Bendahara &amp; Pembaca hanya lihat.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Lock class="w-4 h-4 text-[var(--warn-fg)] shrink-0" aria-hidden="true" />
                        <span>Registrasi publik dimatikan; akun dikelola bendahara.</span>
                    </div>
                </div>
            </Card>

            <!-- Kartu Form Login (FR-AUTH-07: tanpa tautan daftar publik) -->
            <Card class="flex flex-col justify-center !p-3">
                <div class="flex items-center gap-2 md:hidden mb-5">
                    <img
                        v-if="schoolLogoUrl"
                        :src="schoolLogoUrl"
                        :alt="`Logo ${schoolName}`"
                        width="28"
                        height="28"
                        class="w-7 h-7 rounded-[var(--radius-sm)] object-contain bg-white border border-[var(--border-default)] p-0.5 shrink-0"
                    />
                    <div
                        v-else
                        class="w-7 h-7 rounded-[var(--radius-sm)] bg-[#266df0] text-white grid place-items-center font-bold text-[11px] shrink-0"
                    >
                        {{ shortCode }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold truncate">{{ schoolName }}</div>
                        <div class="text-[11px] text-[var(--text-muted)] truncate">{{ systemName }}</div>
                    </div>
                </div>

                <h1 class="text-lg font-semibold text-[var(--text-primary)]">Masuk ke Ruang Kerja</h1>
                <p class="mt-1 text-[12.5px] text-[var(--text-secondary)]">
                    Gunakan email dan kata sandi yang didaftarkan oleh Bendahara Sekolah.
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

                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label for="password" class="text-[12px] font-medium text-[var(--text-secondary)]">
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
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            password-toggle
                            required
                            placeholder="Masukkan kata sandi"
                            :error="form.errors.password"
                        />
                    </div>

                    <Checkbox
                        id="remember"
                        v-model="form.remember"
                        label="Ingat sesi di perangkat ini"
                    />

                    <Button
                        type="submit"
                        variant="primary"
                        size="lg"
                        block
                        :loading="form.processing"
                    >
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </Button>
                </form>

                <p class="mt-5 text-center text-[11.5px] text-[var(--text-muted)]">
                    Akun hanya dibuat oleh Bendahara Sekolah.
                </p>
            </Card>
        </div>
    </div>
</template>
