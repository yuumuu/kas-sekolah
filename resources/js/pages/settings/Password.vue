<script setup lang="ts">
import { Button, Card, Input, UiAlert } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Pengaturan Kata Sandi',
        href: '/settings/password',
    },
];

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function updatePassword() {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: (errors) => {
            if (errors.password) {
                form.reset('password', 'password_confirmation');
            }
            if (errors.current_password) {
                form.reset('current_password');
            }
        },
    });
}
</script>

<template>
    <AppLayout title="Kata Sandi" icon="settings" :breadcrumbs="breadcrumbItems">
        <Head title="Kata Sandi — Pengaturan" />

        <SettingsLayout>
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h3 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Ubah Kata Sandi</h3>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Gunakan kata sandi yang panjang dan acak agar akun tetap aman.
                        </p>
                    </div>
                </template>

                <form class="space-y-4" @submit.prevent="updatePassword">
                    <UiAlert v-if="form.recentlySuccessful" variant="success">
                        Kata sandi berhasil diperbarui.
                    </UiAlert>

                    <Input
                        id="current_password"
                        v-model="form.current_password"
                        type="password"
                        password-toggle
                        label="Kata Sandi Saat Ini"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi saat ini"
                        :error="form.errors.current_password"
                    />

                    <Input
                        id="password"
                        v-model="form.password"
                        type="password"
                        password-toggle
                        label="Kata Sandi Baru"
                        required
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        :error="form.errors.password"
                    />

                    <Input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        password-toggle
                        label="Konfirmasi Kata Sandi Baru"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        :error="form.errors.password_confirmation"
                    />

                    <div class="pt-2 flex justify-end">
                        <Button type="submit" variant="primary" :loading="form.processing">
                            Simpan Kata Sandi
                        </Button>
                    </div>
                </form>
            </Card>
        </SettingsLayout>
    </AppLayout>
</template>
