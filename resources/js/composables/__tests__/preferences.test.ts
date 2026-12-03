import { resetIconPackForTest, useIconPack } from '@/composables/useIconPack';
import { resetTableDensityForTest, useTableDensity } from '@/composables/useTableDensity';
import { beforeEach, describe, expect, it } from 'vitest';

describe('Preferensi UI Attio & paket ikon dinamis', () => {
    beforeEach(() => {
        window.localStorage.clear();
        resetIconPackForTest();
        resetTableDensityForTest();
    });

    it('menjadikan ikon sticker sebagai default dan dapat diganti ke solar/vadivam/pixelarticons', () => {
        const { iconPack, setIconPack } = useIconPack();
        expect(iconPack.value).toBe('sticker');

        setIconPack('solar');
        expect(iconPack.value).toBe('solar');
        expect(window.localStorage.getItem('kas_icon_pack')).toBe('solar');

        setIconPack('vadivam');
        expect(iconPack.value).toBe('vadivam');
        expect(window.localStorage.getItem('kas_icon_pack')).toBe('vadivam');
    });

    it('menyimpan preferensi kerapatan tabel compact/comfortable di localStorage', () => {
        const { density, setDensity } = useTableDensity();
        expect(density.value).toBe('compact');

        setDensity('comfortable');
        expect(density.value).toBe('comfortable');
        expect(window.localStorage.getItem('kas_table_density')).toBe('comfortable');
    });
});
