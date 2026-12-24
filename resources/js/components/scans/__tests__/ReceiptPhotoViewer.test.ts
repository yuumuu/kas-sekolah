import ReceiptPhotoViewer from '@/components/scans/ReceiptPhotoViewer.vue';
import type { AttachmentItem } from '@/types';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { nextTick } from 'vue';

const sampleAttachments: AttachmentItem[] = [
    {
        id: 1,
        original_name: 'kuitansi-atk.png',
        mime: 'image/png',
        size: 124000,
        url: '/attachments/1/view',
        download_url: '/attachments/1/download',
    },
];

describe('ReceiptPhotoViewer', () => {
    it('mendukung zoom-in hingga 300% tanpa dibatasi max-w-full, zoom-out hingga 50%, dan reset ke 100%', async () => {
        const wrapper = mount(ReceiptPhotoViewer, {
            props: { attachments: sampleAttachments },
        });

        const img = wrapper.find('img');
        expect(img.exists()).toBe(true);
        expect(img.classes()).not.toContain('max-w-full');
        expect(img.classes()).toContain('max-w-none');
        expect((img.element as HTMLImageElement).style.width).toBe('100%');

        const zoomInBtn = wrapper.find('button[aria-label="Perbesar gambar"]');
        const zoomOutBtn = wrapper.find('button[aria-label="Perkecil gambar"]');
        const resetBtn = wrapper.find('button[aria-label="Kembalikan zoom ke 100 persen"]');
        const rotateBtn = wrapper.find('button[aria-label="Putar gambar 90 derajat"]');

        await zoomInBtn.trigger('click');
        await nextTick();
        expect(resetBtn.text()).toContain('125%');
        expect((img.element as HTMLImageElement).style.width).toBe('125%');

        await zoomInBtn.trigger('click');
        await nextTick();
        expect(resetBtn.text()).toContain('150%');
        expect((img.element as HTMLImageElement).style.width).toBe('150%');

        for (let i = 0; i < 10; i++) {
            await zoomInBtn.trigger('click');
        }
        await nextTick();
        expect(resetBtn.text()).toContain('300%');
        expect((img.element as HTMLImageElement).style.width).toBe('300%');
        expect(zoomInBtn.attributes('disabled')).toBeDefined();

        await rotateBtn.trigger('click');
        await nextTick();
        expect((img.element as HTMLImageElement).style.transform).toBe('rotate(90deg)');

        await resetBtn.trigger('click');
        await nextTick();
        expect(resetBtn.text()).toContain('100%');
        expect((img.element as HTMLImageElement).style.width).toBe('100%');
        expect((img.element as HTMLImageElement).style.transform).toBe('rotate(0deg)');

        for (let i = 0; i < 4; i++) {
            await zoomOutBtn.trigger('click');
        }
        await nextTick();
        expect(resetBtn.text()).toContain('50%');
        expect((img.element as HTMLImageElement).style.width).toBe('50%');
        expect(zoomOutBtn.attributes('disabled')).toBeDefined();
    });
});
