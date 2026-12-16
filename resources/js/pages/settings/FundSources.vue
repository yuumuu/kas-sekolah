<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    Input,
    Modal,
    Switch,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

interface FundSourceItem {
    id: number;
    name: string;
    is_active: boolean;
    is_used: boolean;
}

defineProps<{
    fundSources: FundSourceItem[];
}>();

const showModal = ref(false);
const editing = ref<FundSourceItem | null>(null);
const deletingItem = ref<FundSourceItem | null>(null);

const form = useForm({
    name: '',
    is_active: true as boolean,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: FundSourceItem) {
    editing.value = item;
    form.clearErrors();
    form.name = item.name;
    form.is_active = item.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('settings.fund-sources.update', { fundSource: editing.value.id }), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('settings.fund-sources.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
}

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.fund-sources.destroy', { fundSource: id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Sumber Dana — Pengaturan" />

    <SettingsLayout title="Pengaturan · Sumber Dana" active-tab="fund-sources">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Sumber Dana (FR-MST-05)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Wajib dipilih di setiap transaksi untuk rekap arus masuk dan keluar (BR-10). Sumber dana terpakai hanya dapat dinonaktifkan (BR-07).
                    </p>
                </div>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Sumber Dana
                </Button>
            </div>

            <div class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Nama Sumber Dana</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="src in fundSources" :key="src.id">
                                <td class="font-medium">{{ src.name }}</td>
                                <td>
                                    <Badge :variant="src.is_active ? 'success' : 'neutral'" size="sm" dot>
                                        {{ src.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </Badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Button size="xs" variant="secondary" @click="openEdit(src)">Ubah</Button>
                                        <Button
                                            v-if="!src.is_used"
                                            size="xs"
                                            variant="danger"
                                            @click="deletingItem = src"
                                        >
                                            Hapus
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Modal
                :open="showModal"
                :title="editing ? 'Ubah Sumber Dana' : 'Tambah Sumber Dana'"
                size="sm"
                @close="showModal = false"
            >
                <form id="fund-source-form" class="space-y-4" @submit.prevent="submit">
                    <Input
                        id="fs-name"
                        v-model="form.name"
                        label="Nama Sumber Dana"
                        required
                        placeholder="Mis. BOS, SPP, Komite, Donasi"
                        :error="form.errors.name"
                    />
                    <Switch id="fs-active" v-model="form.is_active" label="Sumber dana aktif" />
                </form>

                <template #footer>
                    <Button variant="secondary" @click="showModal = false">Batal</Button>
                    <Button type="submit" form="fund-source-form" variant="primary" :loading="form.processing">Simpan</Button>
                </template>
            </Modal>

            <AlertDialog
                :open="deletingItem !== null"
                title="Hapus Sumber Dana?"
                :description="deletingItem ? `Sumber dana &quot;${deletingItem.name}&quot; akan dihapus permanen.` : ''"
                confirm-label="Ya, Hapus"
                @cancel="deletingItem = null"
                @confirm="confirmDestroy"
            />
        </div>
    </SettingsLayout>
</template>
