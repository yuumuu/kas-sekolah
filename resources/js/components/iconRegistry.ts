import type { IconPack } from '@/composables/useIconPack';
import type { Component } from 'vue';

// Deep imports agar Vite build & vue-tsc hanya memuat ~15 ikon per paket (tree-shaking optimal).
// Default: Sticker (MIT) | Solar Bold Duotone (CC BY 4.0) | Vadivam (MIT) | Pixelarticons (MIT).

// Sticker (@icons-d2/vue/sticker)
import StickerAlertTriangle from '@icons-d2/vue/sticker/icons/alert-triangle';
import StickerArrowDownLeft from '@icons-d2/vue/sticker/icons/arrow-down-left';
import StickerArrowUpRight from '@icons-d2/vue/sticker/icons/arrow-up-right';
import StickerBookOpenText from '@icons-d2/vue/sticker/icons/book-open-text';
import StickerChartBar from '@icons-d2/vue/sticker/icons/chart-bar';
import StickerFolderOpen from '@icons-d2/vue/sticker/icons/folder-open';
import StickerLock from '@icons-d2/vue/sticker/icons/lock';
import StickerMinusCircle from '@icons-d2/vue/sticker/icons/minus-circle';
import StickerPiggyBank from '@icons-d2/vue/sticker/icons/piggy-bank';
import StickerPlusCircle from '@icons-d2/vue/sticker/icons/plus-circle';
import StickerReceiptText from '@icons-d2/vue/sticker/icons/receipt-text';
import StickerScan from '@icons-d2/vue/sticker/icons/scan';
import StickerSettings from '@icons-d2/vue/sticker/icons/settings';
import StickerShieldCheck from '@icons-d2/vue/sticker/icons/shield-check';
import StickerWallet from '@icons-d2/vue/sticker/icons/wallet';

// Solar Bold Duotone (@icons-d2/vue) — seluruhnya Bold Duotone seragam
import SolarAddCircle from '@icons-d2/vue/icons/add-circle-bold-duotone';
import SolarArrowLeftDown from '@icons-d2/vue/icons/arrow-left-down-bold-duotone';
import SolarArrowRightUp from '@icons-d2/vue/icons/arrow-right-up-bold-duotone';
import SolarBook2 from '@icons-d2/vue/icons/book-2-bold-duotone';
import SolarChartSquare from '@icons-d2/vue/icons/chart-square-bold-duotone';
import SolarDangerTriangle from '@icons-d2/vue/icons/danger-triangle-bold-duotone';
import SolarDocumentText from '@icons-d2/vue/icons/document-text-bold-duotone';
import SolarFolderOpen from '@icons-d2/vue/icons/folder-open-bold-duotone';
import SolarLockKeyhole from '@icons-d2/vue/icons/lock-keyhole-bold-duotone';
import SolarMinusCircle from '@icons-d2/vue/icons/minus-circle-bold-duotone';
import SolarSafeSquare from '@icons-d2/vue/icons/safe-square-bold-duotone';
import SolarScanner from '@icons-d2/vue/icons/scanner-bold-duotone';
import SolarSettings from '@icons-d2/vue/icons/settings-bold-duotone';
import SolarShieldCheck from '@icons-d2/vue/icons/shield-check-bold-duotone';
import SolarWalletMoney from '@icons-d2/vue/icons/wallet-money-bold-duotone';

// Vadivam (@icons-d2/vue/vadivam)
import VadivamArrowDownLeft from '@icons-d2/vue/vadivam/icons/arrow-down-left';
import VadivamArrowUpRight from '@icons-d2/vue/vadivam/icons/arrow-up-right';
import VadivamBookOpen from '@icons-d2/vue/vadivam/icons/book-open';
import VadivamChartBar from '@icons-d2/vue/vadivam/icons/chart-bar';
import VadivamCircleExclamation from '@icons-d2/vue/vadivam/icons/circle-exclamation-point';
import VadivamCircleMinus from '@icons-d2/vue/vadivam/icons/circle-minus';
import VadivamCirclePlus from '@icons-d2/vue/vadivam/icons/circle-plus';
import VadivamFileText from '@icons-d2/vue/vadivam/icons/file-text';
import VadivamFolderOpen from '@icons-d2/vue/vadivam/icons/folder-open';
import VadivamLandmark from '@icons-d2/vue/vadivam/icons/landmark';
import VadivamLock from '@icons-d2/vue/vadivam/icons/lock';
import VadivamScan from '@icons-d2/vue/vadivam/icons/scan';
import VadivamSettings from '@icons-d2/vue/vadivam/icons/settings';
import VadivamShieldCheck from '@icons-d2/vue/vadivam/icons/shield-check';
import VadivamWallet from '@icons-d2/vue/vadivam/icons/wallet';

// Pixelarticons (@icons-d2/vue/pixelarticons)
import PixelArrowDownBox from '@icons-d2/vue/pixelarticons/icons/arrow-down-box';
import PixelArrowUpBox from '@icons-d2/vue/pixelarticons/icons/arrow-up-box';
import PixelAvatarMinus from '@icons-d2/vue/pixelarticons/icons/avatar-circle-minus';
import PixelAvatarPlus from '@icons-d2/vue/pixelarticons/icons/avatar-circle-plus';
import PixelBookOpen from '@icons-d2/vue/pixelarticons/icons/book-open';
import PixelChartBar from '@icons-d2/vue/pixelarticons/icons/chart-bar-big';
import PixelCoins from '@icons-d2/vue/pixelarticons/icons/coins';
import PixelFileText from '@icons-d2/vue/pixelarticons/icons/file-text';
import PixelFolder from '@icons-d2/vue/pixelarticons/icons/folder';
import PixelLock from '@icons-d2/vue/pixelarticons/icons/lock';
import PixelScanBarcode from '@icons-d2/vue/pixelarticons/icons/scan-barcode';
import PixelSettingsCog from '@icons-d2/vue/pixelarticons/icons/settings-cog';
import PixelShield from '@icons-d2/vue/pixelarticons/icons/shield';
import PixelWallet from '@icons-d2/vue/pixelarticons/icons/wallet';
import PixelWarningDiamond from '@icons-d2/vue/pixelarticons/icons/warning-diamond';

export type AppIconName =
    | 'dashboard'
    | 'cash-in'
    | 'cash-out'
    | 'ledger'
    | 'scan'
    | 'report'
    | 'audit'
    | 'settings'
    | 'wallet'
    | 'safe'
    | 'plus-circle'
    | 'minus-circle'
    | 'warning'
    | 'lock'
    | 'empty-folder';

export const ICON_REGISTRY: Record<IconPack, Record<AppIconName, Component>> = {
    sticker: {
        dashboard: StickerChartBar,
        'cash-in': StickerArrowDownLeft,
        'cash-out': StickerArrowUpRight,
        ledger: StickerBookOpenText,
        scan: StickerScan,
        report: StickerReceiptText,
        audit: StickerShieldCheck,
        settings: StickerSettings,
        wallet: StickerWallet,
        safe: StickerPiggyBank,
        'plus-circle': StickerPlusCircle,
        'minus-circle': StickerMinusCircle,
        warning: StickerAlertTriangle,
        lock: StickerLock,
        'empty-folder': StickerFolderOpen,
    },
    solar: {
        dashboard: SolarChartSquare,
        'cash-in': SolarArrowLeftDown,
        'cash-out': SolarArrowRightUp,
        ledger: SolarBook2,
        scan: SolarScanner,
        report: SolarDocumentText,
        audit: SolarShieldCheck,
        settings: SolarSettings,
        wallet: SolarWalletMoney,
        safe: SolarSafeSquare,
        'plus-circle': SolarAddCircle,
        'minus-circle': SolarMinusCircle,
        warning: SolarDangerTriangle,
        lock: SolarLockKeyhole,
        'empty-folder': SolarFolderOpen,
    },
    vadivam: {
        dashboard: VadivamChartBar,
        'cash-in': VadivamArrowDownLeft,
        'cash-out': VadivamArrowUpRight,
        ledger: VadivamBookOpen,
        scan: VadivamScan,
        report: VadivamFileText,
        audit: VadivamShieldCheck,
        settings: VadivamSettings,
        wallet: VadivamWallet,
        safe: VadivamLandmark,
        'plus-circle': VadivamCirclePlus,
        'minus-circle': VadivamCircleMinus,
        warning: VadivamCircleExclamation,
        lock: VadivamLock,
        'empty-folder': VadivamFolderOpen,
    },
    pixelarticons: {
        dashboard: PixelChartBar,
        'cash-in': PixelArrowDownBox,
        'cash-out': PixelArrowUpBox,
        ledger: PixelBookOpen,
        scan: PixelScanBarcode,
        report: PixelFileText,
        audit: PixelShield,
        settings: PixelSettingsCog,
        wallet: PixelWallet,
        safe: PixelCoins,
        'plus-circle': PixelAvatarPlus,
        'minus-circle': PixelAvatarMinus,
        warning: PixelWarningDiamond,
        lock: PixelLock,
        'empty-folder': PixelFolder,
    },
};
