import { ref } from 'vue';

export type ThemeMode = 'light' | 'dark';

const STORAGE_KEY = 'kas_theme';
const theme = ref<ThemeMode>('light');
let initialized = false;

function applyTheme(mode: ThemeMode): void {
    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', mode === 'dark');
    }
}

export function useTheme() {
    if (!initialized && typeof window !== 'undefined') {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        theme.value = saved === 'dark' ? 'dark' : 'light';
        applyTheme(theme.value);
        initialized = true;
    }

    function setTheme(mode: ThemeMode): void {
        theme.value = mode;
        applyTheme(mode);
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, mode);
        }
    }

    function toggleTheme(): void {
        setTheme(theme.value === 'dark' ? 'light' : 'dark');
    }

    return { theme, setTheme, toggleTheme };
}
