import type { LucideIcon } from 'lucide-vue-next';

export type UserRole = 'bendahara' | 'pembaca';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    is_active: boolean;
    last_login_at?: string | null;
    avatar?: string;
    email_verified_at?: string | null;
    created_at?: string;
    updated_at?: string;
}

export interface Auth {
    user: User;
}

export interface SchoolProfile {
    id: number;
    name: string;
    address: string | null;
    logo_path: string | null;
    treasurer_name: string | null;
    principal_name: string | null;
}

export interface AppSettings {
    receipt_required_threshold: number;
    max_upload_size_mb: number;
    max_scan_photos: number;
    cash_negative_policy: 'warn' | 'block';
    allow_future_transaction_date: boolean;
    ocr_enabled: boolean;
    ocr_draft_retention_days: number;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    auth: Auth;
    schoolProfile: SchoolProfile | null;
    appSettings: AppSettings | null;
    flash?: FlashMessages;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    [key: string]: unknown;
}

export type TransactionType = 'in' | 'out';
export type TransactionStatus = 'posted' | 'void';
export type TransactionSource = 'manual' | 'ocr';

export interface AccountOption {
    id: number;
    name: string;
    type: 'bank' | 'cash';
    opening_date?: string;
    is_active: boolean;
}

export interface CategoryOption {
    id: number;
    name: string;
    type: TransactionType;
    is_active: boolean;
}

export interface FundSourceOption {
    id: number;
    name: string;
    is_active: boolean;
}

export interface LedgerRow {
    id: number;
    trx_date: string;
    type: TransactionType;
    status: TransactionStatus;
    source: TransactionSource;
    amount: number;
    description: string;
    counterparty: string | null;
    reference_no: string | null;
    void_reason: string | null;
    account: { id: number; name: string; type: 'bank' | 'cash' } | null;
    category: { id: number; name: string; type: TransactionType } | null;
    fund_source: { id: number; name: string } | null;
    creator_name: string | null;
    attachments_count: number;
    running_balance: number | null;
}

export interface AttachmentItem {
    id: number;
    original_name: string;
    mime: string;
    size: number;
    sha256?: string;
    url: string;
    download_url?: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
