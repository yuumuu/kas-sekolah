import CameraCaptureModal from '@/components/scans/CameraCaptureModal.vue';
import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

describe('CameraCaptureModal', () => {
    const originalMediaDevices = navigator.mediaDevices;

    afterEach(() => {
        Object.defineProperty(navigator, 'mediaDevices', {
            configurable: true,
            value: originalMediaDevices,
        });
        document.body.innerHTML = '';
    });

    it('menampilkan pesan fallback ramah saat getUserMedia tidak tersedia', async () => {
        Object.defineProperty(navigator, 'mediaDevices', {
            configurable: true,
            value: undefined,
        });

        const wrapper = mount(CameraCaptureModal, {
            props: {
                open: true,
                capturedCount: 0,
                maxPhotos: 5,
            },
            attachTo: document.body,
        });

        await nextTick();
        expect(document.body.textContent).toContain('Kamera Langsung Tidak Tersedia');

        const fallbackBtn = Array.from(document.body.querySelectorAll('button')).find((b) =>
            b.textContent?.includes('Pilih File / Kamera Bawaan'),
        );
        expect(fallbackBtn).toBeDefined();
        fallbackBtn!.click();
        await nextTick();

        expect(wrapper.emitted('fallback')).toBeTruthy();
        expect(wrapper.emitted('close')).toBeTruthy();
        wrapper.unmount();
    });

    it('menghentikan semua track kamera saat modal ditutup atau di-unmount', async () => {
        const stopSpy = vi.fn();
        const mockStream = {
            getTracks: () => [{ stop: stopSpy }],
        } as unknown as MediaStream;

        Object.defineProperty(navigator, 'mediaDevices', {
            configurable: true,
            value: {
                getUserMedia: vi.fn().mockResolvedValue(mockStream),
            },
        });

        const wrapper = mount(CameraCaptureModal, {
            props: {
                open: true,
                capturedCount: 0,
                maxPhotos: 5,
            },
            attachTo: document.body,
        });

        await Promise.resolve();
        await nextTick();
        await wrapper.setProps({ open: false });
        await nextTick();

        expect(stopSpy).toHaveBeenCalled();
        wrapper.unmount();
    });
});
