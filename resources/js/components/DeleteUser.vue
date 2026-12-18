<script setup lang="ts">
import { Button, Card, Input, Modal, UiAlert } from '@/components/ui/kit';
import { useForm } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

const modalOpen = ref(false);

const form = useForm({
    password: '',
});

function openModal() {
    form.clearErrors();
    form.reset();
    modalOpen.value = true;
}

function closeModal() {
    modalOpen.value = false;
    form.clearErrors();
    form.reset();
}

function submitDelete() {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onFinish: () => form.reset(),
    });
}
</script>

<template>
    <Card variant="bordered" padding="lg" class="!border-[var(--danger-border)]">
        <template #header>
            <div>
                <h3 class="text-[14.5px] font-semibold text-[var(--danger-fg)]">Hapus Akun</h3>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Hapus akun beserta seluruh data terkait secara permanen.
                </p>
            </div>
        </template>

        <div class="space-y-4">
            <UiAlert variant="danger" title="Peringatan">
                Tindakan ini tidak dapat dibatalkan. Pastikan tidak ada data penting sebelum melanjutkan.
            </UiAlert>

            <Button variant="danger" @click="openModal">
                <template #icon-left>
                    <Trash2 class="w-4 h-4" aria-hidden="true" />
                </template>
                Hapus Akun
            </Button>
        </div>

        <Modal
            :open="modalOpen"
            title="Yakin ingin menghapus akun?"
            description="Setelah akun dihapus, seluruh data yang terkait akan dihapus permanen. Masukkan kata sandi Anda untuk konfirmasi."
            size="sm"
            @close="closeModal"
        >
            <form id="delete-user-form" class="space-y-4" @submit.prevent="submitDelete">
                <Input
                    id="delete-user-password"
                    v-model="form.password"
                    type="password"
                    password-toggle
                    label="Kata Sandi"
                    required
                    placeholder="Masukkan kata sandi Anda"
                    :error="form.errors.password"
                />
            </form>

            <template #footer>
                <Button variant="secondary" @click="closeModal">Batal</Button>
                <Button type="submit" form="delete-user-form" variant="danger" :loading="form.processing">
                    Ya, Hapus Akun
                </Button>
            </template>
        </Modal>
    </Card>
</template>
