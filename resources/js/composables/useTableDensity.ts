import { ref } from 'vue';

export type TableDensity = 'compact' | 'comfortable';

const STORAGE_KEY = 'kas_table_density';
const density = ref<TableDensity>('compact');
let initialized = false;

export function useTableDensity() {
    if (!initialized && typeof window !== 'undefined') {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        density.value = saved === 'comfortable' ? 'comfortable' : 'compact';
        initialized = true;
    }

    function setDensity(mode: TableDensity): void {
        density.value = mode;
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, mode);
        }
    }

    return { density, setDensity };
}

export function resetTableDensityForTest(): void {
    initialized = false;
    density.value = 'compact';
}
