<script setup lang="ts">
import { Button, Card, UiAlert } from '@/components/ui/kit';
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
        <Card class="w-full max-w-[400px] !p-3">
            <div class="space-y-4">
                <h1 class="text-lg font-semibold text-[var(--text-primary)]">Verifikasi Email</h1>
                <p class="text-[12.5px] text-[var(--text-secondary)]">
                    Silakan verifikasi alamat email Anda melalui tautan yang telah dikirimkan.
                </p>

                <UiAlert v-if="status === 'verification-link-sent'" variant="success">
                    Tautan verifikasi baru telah dikirim ke email Anda.
                </UiAlert>

                <form @submit.prevent="submit" class="space-y-3">
                    <Button type="submit" variant="primary" size="lg" block :loading="form.processing">
                        Kirim Ulang Tautan Verifikasi
                    </Button>
                    <div class="text-center">
                        <Link :href="route('logout')" method="post" as="button" class="text-[12.5px] text-[var(--link-fg)] hover:underline">
                            Keluar
                        </Link>
                    </div>
                </form>
            </div>
        </Card>
    </div>
</template>
