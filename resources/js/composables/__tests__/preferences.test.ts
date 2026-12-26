import { resetIconPackForTest, useIconPack } from '@/composables/useIconPack';
import { resetTableDensityForTest, useTableDensity } from '@/composables/useTableDensity';
import { useTextScale } from '@/composables/useTextScale';
import { useAppearance } from '@/composables/useAppearance';
import { resetThemeForTest, useTheme } from '@/composables/useTheme';
import { beforeEach, describe, expect, it, vi } from 'vitest';

function mockMatchMedia(prefersDark: boolean) {
    Object.defineProperty(window, 'matchMedia', {
        writable: true,
        configurable: true,
        value: vi.fn().mockImplementation((query: string) => ({
            matches: query.includes('prefers-color-scheme: dark') ? prefersDark : false,
            media: query,
            onchange: null,
            addListener: vi.fn(),
            removeListener: vi.fn(),
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
            dispatchEvent: vi.fn(),
        })),
    });
}

describe('Preferensi UI Attio & paket ikon dinamis', () => {
    beforeEach(() => {
        window.localStorage.clear();
        resetIconPackForTest();
        resetTableDensityForTest();
        resetThemeForTest();
        mockMatchMedia(false);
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

    it('tetap mode terang secara bawaan walau OS gelap dan tidak berubah saat useAppearance dipanggil', () => {
        mockMatchMedia(true);

        const { theme, appearance } = useTheme();
        expect(appearance.value).toBe('light');
        expect(theme.value).toBe('light');
        expect(document.documentElement.classList.contains('dark')).toBe(false);

        const appState = useAppearance();
        expect(appState.appearance.value).toBe('light');
        expect(appState.theme.value).toBe('light');
        expect(document.documentElement.classList.contains('dark')).toBe(false);
    });

    it('menyinkronkan toggleTheme dan mode sistem pada satu kunci kas_theme', () => {
        mockMatchMedia(true);

        const { theme, appearance, setAppearance, toggleTheme } = useTheme();
        expect(theme.value).toBe('light');

        toggleTheme();
        expect(appearance.value).toBe('dark');
        expect(theme.value).toBe('dark');
        expect(window.localStorage.getItem('kas_theme')).toBe('dark');
        expect(document.documentElement.classList.contains('dark')).toBe(true);

        setAppearance('system');
        expect(appearance.value).toBe('system');
        expect(theme.value).toBe('dark');
        expect(window.localStorage.getItem('kas_theme')).toBe('system');

        toggleTheme();
        expect(appearance.value).toBe('light');
        expect(theme.value).toBe('light');
        expect(document.documentElement.classList.contains('dark')).toBe(false);
    });

    it('mengatur ukuran teks normal/large dan menyimpannya ke localStorage', () => {
        const { textScale, setTextScale } = useTextScale();
        expect(textScale.value).toBe('normal');
        expect(document.documentElement.classList.contains('text-scale-large')).toBe(false);

        setTextScale('large');
        expect(textScale.value).toBe('large');
        expect(window.localStorage.getItem('kas_text_scale')).toBe('large');
        expect(document.documentElement.classList.contains('text-scale-large')).toBe(true);

        setTextScale('normal');
        expect(document.documentElement.classList.contains('text-scale-large')).toBe(false);
    });
});
