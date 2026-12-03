<script setup lang="ts">
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { SharedData, User, UserRole } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps<{
    users: User[];
    activeBendaharaCount: number;
}>();

const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth.user?.id);

const showModal = ref(false);
const editingUser = ref<User | null>(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'pembaca' as UserRole,
    is_active: true as boolean,
});

function openCreate() {
    editingUser.value = null;
    form.reset();
    form.role = 'pembaca';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(user: User) {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.role;
    form.is_active = user.is_active;
    showModal.value = true;
}

function submit() {
    if (editingUser.value) {
        form.put(route('settings.users.update', { user: editingUser.value.id }), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('settings.users.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
}

function toggleActive(user: User) {
    router.patch(route('settings.users.toggle-active', { user: user.id }), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Pengguna & Peran — Pengaturan" />

    <SettingsLayout title="Pengaturan · Pengguna & Peran" active-tab="users">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Pengguna &amp; Peran (FR-AUTH-04)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Bendahara dapat menambah bendahara cadangan dan akun pembaca (hanya lihat). Registrasi publik dimatikan.
                    </p>
                </div>
                <button type="button" class="attio-btn-primary" @click="openCreate">+ Tambah Pengguna</button>
            </div>

            <div class="border border-[var(--border-default)] rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Peran</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in users" :key="user.id">
                                <td class="font-medium">
                                    {{ user.name }}
                                    <span v-if="user.id === currentUserId" class="ml-1.5 text-[11px] text-[var(--text-muted)]">(Anda)</span>
                                </td>
                                <td class="text-[var(--text-secondary)]">{{ user.email }}</td>
                                <td>
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-medium"
                                        :class="user.role === 'bendahara'
                                            ? 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                                            : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]'"
                                    >
                                        {{ user.role === 'bendahara' ? 'Bendahara' : 'Pembaca' }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-medium"
                                        :class="user.is_active
                                            ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                            : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-muted)]'"
                                    >
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]" @click="openEdit(user)">
                                        Ubah
                                    </button>
                                    <button
                                        v-if="user.id !== currentUserId"
                                        type="button"
                                        class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]"
                                        @click="toggleActive(user)"
                                    >
                                        {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Form Pengguna -->
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
                <form @submit.prevent="submit" class="w-full max-w-md rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4 shadow-xl">
                    <h3 class="text-base font-semibold">{{ editingUser ? 'Ubah Pengguna' : 'Tambah Pengguna Baru' }}</h3>

                    <div>
                        <label for="u-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Lengkap *</label>
                        <input id="u-name" v-model="form.name" type="text" required class="attio-input" />
                        <p v-if="form.errors.name" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label for="u-email" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Email *</label>
                        <input id="u-email" v-model="form.email" type="email" required class="attio-input" />
                        <p v-if="form.errors.email" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label for="u-role" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Peran *</label>
                        <select id="u-role" v-model="form.role" class="attio-input">
                            <option value="pembaca">Pembaca (Hanya Lihat)</option>
                            <option value="bendahara">Bendahara (Akses Penuh)</option>
                        </select>
                        <p v-if="form.errors.role" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.role }}</p>
                    </div>
                    <div>
                        <label for="u-pass" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                            {{ editingUser ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi *' }}
                        </label>
                        <input id="u-pass" v-model="form.password" type="password" :required="!editingUser" class="attio-input" />
                        <p v-if="form.errors.password" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.password }}</p>
                    </div>
                    <label v-if="editingUser" class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="accent-[#266df0]" />
                        <span>Akun aktif</span>
                    </label>
                    <p v-if="form.errors.is_active" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.is_active }}</p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="attio-btn-secondary" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="attio-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </SettingsLayout>
</template>
