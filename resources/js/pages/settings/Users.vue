<script setup lang="ts">
import {
    Avatar,
    Badge,
    Button,
    Input,
    Modal,
    Switch,
    UiSelect,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { SharedData, User, UserRole } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    users: User[];
    activeBendaharaCount: number;
}>();

const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth.user?.id);

const showModal = ref(false);
const editingUser = ref<User | null>(null);

const roleOptions = [
    { value: 'pembaca', label: 'Pembaca (Hanya Lihat)' },
    { value: 'bendahara', label: 'Bendahara (Akses Penuh)' },
];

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
    form.clearErrors();
    form.role = 'pembaca';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(user: User) {
    editingUser.value = user;
    form.clearErrors();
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
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Pengguna
                </Button>
            </div>

            <div class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden">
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
                                    <div class="flex items-center gap-2">
                                        <Avatar :name="user.name" size="sm" />
                                        <span class="truncate">{{ user.name }}</span>
                                        <span v-if="user.id === currentUserId" class="text-[11px] font-normal text-[var(--text-muted)]">(Anda)</span>
                                    </div>
                                </td>
                                <td class="text-[var(--text-secondary)]">{{ user.email }}</td>
                                <td>
                                    <Badge :variant="user.role === 'bendahara' ? 'info' : 'neutral'" size="sm">
                                        {{ user.role === 'bendahara' ? 'Bendahara' : 'Pembaca' }}
                                    </Badge>
                                </td>
                                <td>
                                    <Badge :variant="user.is_active ? 'success' : 'neutral'" size="sm" dot>
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </Badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Button size="xs" variant="secondary" @click="openEdit(user)">
                                            Ubah
                                        </Button>
                                        <Button
                                            v-if="user.id !== currentUserId"
                                            size="xs"
                                            variant="secondary"
                                            @click="toggleActive(user)"
                                        >
                                            {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Form Pengguna -->
            <Modal
                :open="showModal"
                :title="editingUser ? 'Ubah Pengguna' : 'Tambah Pengguna Baru'"
                size="sm"
                @close="showModal = false"
            >
                <form id="user-form" class="space-y-4" @submit.prevent="submit">
                    <Input
                        id="u-name"
                        v-model="form.name"
                        label="Nama Lengkap"
                        required
                        :error="form.errors.name"
                    />
                    <Input
                        id="u-email"
                        v-model="form.email"
                        type="email"
                        label="Email"
                        required
                        :error="form.errors.email"
                    />
                    <UiSelect
                        id="u-role"
                        :model-value="form.role"
                        :options="roleOptions"
                        label="Peran"
                        required
                        :error="form.errors.role"
                        @update:model-value="(val) => (form.role = val as UserRole)"
                    />
                    <Input
                        id="u-pass"
                        v-model="form.password"
                        type="password"
                        password-toggle
                        :label="editingUser ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi'"
                        :required="!editingUser"
                        :error="form.errors.password"
                    />
                    <div v-if="editingUser" class="space-y-1">
                        <Switch id="u-active" v-model="form.is_active" label="Akun aktif" />
                        <p v-if="form.errors.is_active" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.is_active }}</p>
                    </div>
                </form>

                <template #footer>
                    <Button variant="secondary" @click="showModal = false">Batal</Button>
                    <Button type="submit" form="user-form" variant="primary" :loading="form.processing">Simpan</Button>
                </template>
            </Modal>
        </div>
    </SettingsLayout>
</template>
