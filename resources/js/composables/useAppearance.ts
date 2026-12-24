import { useTheme, type AppearanceMode } from '@/composables/useTheme';

type Appearance = AppearanceMode;

export function updateTheme(value: Appearance): void {
    const { setAppearance } = useTheme();
    setAppearance(value);
}

export function initializeTheme(): void {
    useTheme();
}

export function useAppearance() {
    const { appearance, theme, setAppearance } = useTheme();

    function updateAppearance(value: Appearance): void {
        setAppearance(value);
    }

    return {
        appearance,
        theme,
        updateAppearance,
    };
}
