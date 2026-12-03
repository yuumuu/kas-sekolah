<script setup lang="ts">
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

            <div class="rounded-lg border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4">
                <div>
                    <label for="school-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                        Nama Sekolah *
                    </label>
                    <input id="school-name" v-model="form.name" type="text" required class="attio-input" />
                    <p v-if="form.errors.name" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="school-address" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                        Alamat Sekolah
                    </label>
                    <textarea id="school-address" v-model="form.address" rows="3" class="attio-input min-h-[80px]"></textarea>
                    <p v-if="form.errors.address" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.address }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="treasurer-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                            Nama Bendahara
                        </label>
                        <input id="treasurer-name" v-model="form.treasurer_name" type="text" class="attio-input" />
                    </div>
                    <div>
                        <label for="principal-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                            Nama Kepala Sekolah
                        </label>
                        <input id="principal-name" v-model="form.principal_name" type="text" class="attio-input" />
                    </div>
                </div>

                <div>
                    <label for="school-logo" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                        Logo Sekolah (JPG/PNG/WebP, maks 2 MB)
                    </label>
                    <div class="flex items-center gap-4">
                        <img
                            v-if="profile.logo_path"
                            :src="`/storage/${profile.logo_path}`"
                            alt="Logo sekolah"
                            class="w-14 h-14 rounded-md border border-[var(--border-default)] object-contain bg-white p-1"
                        />
                        <input id="school-logo" type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" class="text-[12.5px]" />
                    </div>
                    <p class="mt-1 text-[11.5px] text-[var(--text-muted)]">
                        Gambar diproses ulang untuk menghapus metadata EXIF (NFR-04).
                    </p>
                    <p v-if="form.errors.logo" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.logo }}</p>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" :disabled="form.processing" class="attio-btn-primary">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                </button>
            </div>
        </form>
    </SettingsLayout>
</template>
