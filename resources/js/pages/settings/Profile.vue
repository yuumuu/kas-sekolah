<script setup lang="ts">
import { Button, Card, Input, Textarea } from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { SchoolProfile } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    profile: SchoolProfile;
}>();

const form = useForm<{
    name: string;
    address: string;
    treasurer_name: string;
    principal_name: string;
    logo: File | null;
}>({
    name: props.profile.name,
    address: props.profile.address ?? '',
    treasurer_name: props.profile.treasurer_name ?? '',
    principal_name: props.profile.principal_name ?? '',
    logo: null,
});

function onFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    form.logo = target.files?.[0] ?? null;
}

function submit() {
    form.post(route('settings.school-profile.update'), {
        forceFormData: true,
        onSuccess: () => {
            form.logo = null;
        },
    });
}
</script>

<template>
    <Head title="Profil Sekolah — Pengaturan" />

    <SettingsLayout title="Pengaturan · Profil Sekolah" active-tab="profile">
        <form @submit.prevent="submit" class="max-w-2xl space-y-5">
            <div>
                <h2 class="text-base font-semibold">Profil Sekolah (FR-MST-03)</h2>
                <p class="text-[12.5px] text-[var(--text-secondary)]">
                    Digunakan sebagai kop dan blok tanda tangan pada laporan bulanan.
                </p>
            </div>

            <Card>
                <template #body>
                    <div class="space-y-4">
                        <Input
                            id="school-name"
                            v-model="form.name"
                            label="Nama Sekolah"
                            required
                            :error="form.errors.name"
                        />

                        <Textarea
                            id="school-address"
                            v-model="form.address"
                            label="Alamat Sekolah"
                            :rows="3"
                            auto-resize
                            :error="form.errors.address"
                        />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <Input
                                id="treasurer-name"
                                v-model="form.treasurer_name"
                                label="Nama Bendahara"
                            />
                            <Input
                                id="principal-name"
                                v-model="form.principal_name"
                                label="Nama Kepala Sekolah"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label for="school-logo" class="block text-[12px] font-medium text-[var(--text-secondary)]">
                                Logo Sekolah (JPG/PNG/WebP, maks 2 MB)
                            </label>
                            <div class="flex flex-wrap items-center gap-4">
                                <img
                                    v-if="profile.logo_path"
                                    :src="`/storage/${profile.logo_path}`"
                                    alt="Logo sekolah"
                                    class="w-14 h-14 rounded-[var(--radius-sm)] border border-[var(--border-default)] object-contain bg-white p-1"
                                />
                                <input
                                    id="school-logo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="text-[12.5px] text-[var(--text-secondary)] file:mr-3 file:rounded-[var(--radius-sm)] file:border file:border-[var(--border-default)] file:bg-[var(--bg-subtle)] file:px-3 file:py-1.5 file:text-[12px] file:font-medium file:text-[var(--text-primary)] hover:file:bg-[var(--bg-hover)]"
                                    @change="onFileChange"
                                />
                            </div>
                            <p class="text-[11.5px] text-[var(--text-muted)]">
                                Gambar diproses ulang untuk menghapus metadata EXIF (NFR-04).
                            </p>
                            <p v-if="form.errors.logo" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.logo }}</p>
                        </div>
                    </div>
                </template>

                <template #footer>
                    <div class="w-full flex justify-end">
                        <Button type="submit" variant="primary" :loading="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                        </Button>
                    </div>
                </template>
            </Card>
        </form>
    </SettingsLayout>
</template>
