import { useSidebarState } from '@/composables/useSidebarState';
import { beforeEach, describe, expect, it } from 'vitest';

describe('useSidebarState', () => {
    beforeEach(() => {
        window.localStorage.clear();
        const { setCollapsed } = useSidebarState();
        setCollapsed(false);
    });

    it('melipat dan memperluas sidebar serta menyimpan ke localStorage', () => {
        const { isCollapsed, toggleSidebar, setCollapsed } = useSidebarState();

        expect(isCollapsed.value).toBe(false);

        toggleSidebar();
        expect(isCollapsed.value).toBe(true);
        expect(window.localStorage.getItem('kas_sidebar_collapsed')).toBe('1');

        toggleSidebar();
        expect(isCollapsed.value).toBe(false);
        expect(window.localStorage.getItem('kas_sidebar_collapsed')).toBe('0');

        setCollapsed(true);
        expect(isCollapsed.value).toBe(true);
        expect(window.localStorage.getItem('kas_sidebar_collapsed')).toBe('1');
    });
});
