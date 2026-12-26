<script setup lang="ts">
import { Button, Card, FileUploader, Input, Textarea, UiSelect, type UploadFileItem } from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { SchoolProfile } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface SignerUserOption {
    id: number;
    name: string;
    role: string;
    position: string | null;
}

const props = withDefaults(
    defineProps<{
        profile: SchoolProfile;
        users?: SignerUserOption[];
    }>(),
    {
        users: () => [],
    },
);

const logoItems = ref<UploadFileItem[]>([]);
const selectedTreasurerUser = ref('');
const selectedPrincipalUser = ref('');

function roleLabel(role: string): string {
    if (role === 'admin') return 'Admin Sistem';
    if (role === 'bendahara') return 'Bendahara';
    return 'Pembaca';
}

const treasurerOptions = computed(() => {
    const sorted = [...props.users].sort((a, b) => {
        const score = (u: SignerUserOption) =>
            (u.position?.toLowerCase().includes('bendahara') ? 0 : u.role === 'bendahara' ? 1 : 2);
        return score(a) - score(b) || a.name.localeCompare(b.name);
    });
    return [
        { value: '', label: 'Ambil cepat dari pengguna...' },
        ...sorted.map((u) => ({
            value: String(u.id),
            label: `${u.name} · ${u.position || roleLabel(u.role)}`,
        })),
    ];
});

const principalOptions = computed(() => {
    const sorted = [...props.users].sort((a, b) => {
        const score = (u: SignerUserOption) =>
            (u.position?.toLowerCase().includes('kepala') ? 0 : u.role === 'pembaca' ? 1 : 2);
        return score(a) - score(b) || a.name.localeCompare(b.name);
    });
    return [
        { value: '', label: 'Ambil cepat dari pengguna...' },
        ...sorted.map((u) => ({
            value: String(u.id),
            label: `${u.name} · ${u.position || roleLabel(u.role)}`,
        })),
    ];
});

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

function pickTreasurer(userId: string) {
    selectedTreasurerUser.value = userId;
    const found = props.users.find((u) => String(u.id) === userId);
    if (found) {
        form.treasurer_name = found.name;
    }
}

function pickPrincipal(userId: string) {
    selectedPrincipalUser.value = userId;
    const found = props.users.find((u) => String(u.id) === userId);
    if (found) {
        form.principal_name = found.name;
    }
}

watch(logoItems, (items) => {
    form.logo = items[0]?.file ?? null;
});

function submit() {
    form.post(route('settings.school-profile.update'), {
        forceFormData: true,
        onSuccess: () => {
            form.logo = null;
            logoItems.value = [];
        },
    });
}
</script>

<template>
    <Head title="Profil Sekolah · Pengaturan" />

    <SettingsLayout title="Pengaturan · Profil Sekolah" active-tab="profile">
        <form @submit.prevent="submit" class="max-w-2xl space-y-5">
            <div>
                <h2 class="text-base font-semibold">Profil Sekolah</h2>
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

                        <div class="space-y-2">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Input
                                        id="treasurer-name"
                                        v-model="form.treasurer_name"
                                        label="Nama Bendahara"
                                        placeholder="Nama lengkap & gelar"
                                        :error="form.errors.treasurer_name"
                                    />
                                    <UiSelect
                                        v-if="users.length > 0"
                                        id="pick-treasurer"
                                        :model-value="selectedTreasurerUser"
                                        :options="treasurerOptions"
                                        size="sm"
                                        aria-label="Pilih nama bendahara dari daftar pengguna"
                                        @update:model-value="pickTreasurer"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Input
                                        id="principal-name"
                                        v-model="form.principal_name"
                                        label="Nama Kepala Sekolah"
                                        placeholder="Nama lengkap & gelar"
                                        :error="form.errors.principal_name"
                                    />
                                    <UiSelect
                                        v-if="users.length > 0"
                                        id="pick-principal"
                                        :model-value="selectedPrincipalUser"
                                        :options="principalOptions"
                                        size="sm"
                                        aria-label="Pilih nama kepala sekolah dari daftar pengguna"
                                        @update:model-value="pickPrincipal"
                                    />
                                </div>
                            </div>
                            <p class="text-[11.5px] text-[var(--text-muted)]">
                                Anda dapat mengisi otomatis dari daftar pengguna lalu menambahkan gelar/NIP, atau mengetik manual bila penanda tangan tidak memiliki akun login.
                            </p>
                        </div>

                        <div class="space-y-2">
                            <div v-if="profile.logo_path" class="flex items-center gap-3">
                                <img
                                    :src="`/storage/${profile.logo_path}`"
                                    alt="Logo sekolah saat ini"
                                    class="w-14 h-14 rounded-[var(--radius-sm)] border border-[var(--border-default)] object-contain bg-white p-1"
                                />
                                <span class="text-[12px] text-[var(--text-secondary)]">Logo sekolah yang sedang aktif</span>
                            </div>

                            <FileUploader
                                v-model="logoItems"
                                :multiple="false"
                                :max-files="1"
                                :max-size-mb="2"
                                accept="image/jpeg,image/png,image/webp"
                                label="Logo Sekolah (JPG/PNG/WebP, maks 2 MB)"
                                hint="Gambar dibersihkan secara otomatis untuk menjaga privasi lokasi dan perangkat."
                                :error="form.errors.logo"
                            />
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
