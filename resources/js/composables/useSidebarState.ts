import { ref } from 'vue';

const STORAGE_KEY = 'kas_sidebar_collapsed';

function readInitialState(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

const isCollapsed = ref<boolean>(readInitialState());

function persist(value: boolean) {
    if (typeof window === 'undefined') {
        return;
    }
    try {
        window.localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
    } catch {
        // Abaikan jika penyimpanan lokal dibatasi browser.
    }
}

export function useSidebarState() {
    function setCollapsed(value: boolean) {
        isCollapsed.value = value;
        persist(value);
    }

    function toggleSidebar() {
        setCollapsed(!isCollapsed.value);
    }

    return {
        isCollapsed,
        setCollapsed,
        toggleSidebar,
    };
}
