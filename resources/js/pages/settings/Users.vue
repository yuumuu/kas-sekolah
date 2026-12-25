<script setup lang="ts">
import {
    Avatar,
    Badge,
    Button,
    DataTable,
    Input,
    Modal,
    Switch,
    Tooltip,
    UiSelect,
    type DataTableColumn,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { SharedData, User, UserRole } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, UserCheck, UserX } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    users: User[];
    activeBendaharaCount: number;
}>();

const search = ref('');
const sortBy = ref<string | null>('name');
const sortDir = ref<'asc' | 'desc'>('asc');

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'email', label: 'Email', sortable: true },
    { key: 'role', label: 'Peran', sortable: true },
    { key: 'is_active', label: 'Status', sortable: true },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const tableRows = computed(() => props.users as unknown as Record<string, unknown>[]);
const asUser = (row: Record<string, unknown>) => row as unknown as User;

const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth.user?.id);
const isAdmin = computed(() => page.props.auth.user?.role === 'admin');

const showModal = ref(false);
const editingUser = ref<User | null>(null);

const roleOptions = computed(() => {
    const base = [
        { value: 'pembaca', label: 'Pembaca (Hanya Lihat)' },
        { value: 'bendahara', label: 'Bendahara (Pengelola Kas)' },
    ];
    if (isAdmin.value) {
        base.push({ value: 'admin', label: 'Admin Sistem (Akses Penuh & Teknis)' });
    }
    return base;
});

function canManageRow(user: User): boolean {
    if (user.role === 'admin' && !isAdmin.value) return false;
    return true;
}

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
    <Head title="Pengguna & Peran · Pengaturan" />

    <SettingsLayout title="Pengaturan · Pengguna & Peran" active-tab="users">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Pengguna &amp; Peran</h2>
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

            <DataTable
                v-model:search="search"
                v-model:sort-by="sortBy"
                v-model:sort-dir="sortDir"
                :columns="columns"
                :rows="tableRows"
                row-key="id"
                client-side
                searchable
                search-placeholder="Cari nama atau email..."
                empty-title="Tidak ada pengguna"
                empty-description="Tambahkan akun bendahara cadangan atau pembaca."
            >
                <template #cell-name="{ row }">
                    <div class="flex items-center gap-2 font-medium">
                        <Avatar :name="asUser(row).name" size="sm" />
                        <span class="truncate">{{ asUser(row).name }}</span>
                        <span v-if="asUser(row).id === currentUserId" class="text-[11px] font-normal text-[var(--text-muted)]">(Anda)</span>
                    </div>
                </template>

                <template #cell-email="{ row }">
                    <span class="text-[var(--text-secondary)]">{{ asUser(row).email }}</span>
                </template>

                <template #cell-role="{ row }">
                    <Badge v-if="asUser(row).role === 'admin'" variant="brand" size="sm">
                        Admin Sistem
                    </Badge>
                    <Badge v-else-if="asUser(row).role === 'bendahara'" variant="info" size="sm">
                        Bendahara
                    </Badge>
                    <Badge v-else variant="neutral" size="sm">
                        Pembaca
                    </Badge>
                </template>

                <template #cell-is_active="{ row }">
                    <Badge v-if="!asUser(row).is_active" variant="neutral" size="sm" dot>
                        Nonaktif
                    </Badge>
                    <span v-else class="inline-flex items-center gap-1.5 text-[12px] text-[var(--text-secondary)]">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true" />
                        <span>Aktif</span>
                    </span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                        <template v-if="canManageRow(asUser(row))">
                            <Tooltip text="Ubah pengguna">
                                <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Ubah pengguna" @click="openEdit(asUser(row))">
                                    <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                            <Tooltip v-if="asUser(row).id !== currentUserId" :text="asUser(row).is_active ? 'Nonaktifkan pengguna' : 'Aktifkan pengguna'">
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    class="!h-7 !w-7"
                                    :class="asUser(row).is_active ? 'text-[var(--warn-fg)] hover:bg-[var(--warn-bg)]' : 'text-[var(--in-fg)] hover:bg-[var(--in-bg)]'"
                                    :aria-label="asUser(row).is_active ? 'Nonaktifkan pengguna' : 'Aktifkan pengguna'"
                                    @click="toggleActive(asUser(row))"
                                >
                                    <UserX v-if="asUser(row).is_active" class="w-3.5 h-3.5" aria-hidden="true" />
                                    <UserCheck v-else class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                        </template>
                        <span v-else class="text-[11.5px] text-[var(--text-muted)]">
                            Khusus Admin
                        </span>
                    </div>
                </template>
            </DataTable>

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
