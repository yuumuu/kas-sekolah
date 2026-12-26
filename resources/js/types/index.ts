import type { LucideIcon } from 'lucide-vue-next';

export type UserRole = 'admin' | 'bendahara' | 'pembaca';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    position?: string | null;
    is_active: boolean;
    last_login_at?: string | null;
    avatar?: string;
    email_verified_at?: string | null;
    created_at?: string;
    updated_at?: string;
}

export interface Auth {
    user: User;
    login_nonce?: string | null;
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
    system_name?: string;
    sidebar_brand_mode?: 'school' | 'system' | 'both';
    system_short_code?: string;
    default_theme?: 'light' | 'dark' | 'system';
    default_icon_pack?: 'sticker' | 'solar' | 'vadivam' | 'pixelarticons';
    default_table_density?: 'compact' | 'comfortable';
    table_striped?: boolean;
    receipt_required_threshold: number;
    max_upload_size_mb: number;
    max_scan_photos: number;
    cash_negative_policy: 'warn' | 'block';
    allow_future_transaction_date: boolean;
    auto_reference_no?: boolean;
    ocr_enabled: boolean;
    ocr_draft_retention_days: number;
    maintenance_notice?: string | null;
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
    notifications?: NotificationSummary;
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
export type TransactionSource = 'manual' | 'ocr' | 'transfer';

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
    keywords?: string | null;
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
    is_transfer?: boolean;
    transfer_group_id?: string | null;
    transfer_pair_id?: number | null;
    transfer_pair_account_name?: string | null;
    affects_totals?: boolean;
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
    attachments?: AttachmentItem[];
    running_balance: number | null;
}

export interface AttachmentItem {
    id: number;
    original_name: string;
    mime: string;
    size: number;
    sha256?: string;
    sort_order?: number;
    url: string;
    download_url?: string;
}

export type OcrScanStatus =
    | 'uploaded'
    | 'queued'
    | 'processing'
    | 'needs_review'
    | 'confirmed'
    | 'discarded'
    | 'failed';

export type ReceiptTypeValue =
    | 'struk'
    | 'nota_cetak'
    | 'tulis_tangan'
    | 'bukti_transfer'
    | 'lainnya';

export interface ReceiptTypeOption {
    value: ReceiptTypeValue;
    label: string;
}

export interface OcrLineItem {
    name: string;
    qty: number;
    unit_price: number | null;
    subtotal: number | null;
}

export interface CategorySuggestion {
    category_id: number;
    category_name: string;
    score: number;
    matched_keywords: string[];
    confidence: 'high' | 'medium' | 'low';
}

export interface OcrBreakdown {
    items: OcrLineItem[];
    subtotal: number | null;
    discount: number | null;
    tax: number | null;
    receipt_type: ReceiptTypeValue | null;
}

export interface OcrResultData {
    date: string | null;
    total: number | null;
    vendor: string | null;
    subtotal?: number | null;
    discount?: number | null;
    tax?: number | null;
    receipt_type: ReceiptTypeValue | null;
    is_handwritten: boolean;
    has_receipt_keywords: boolean;
    low_confidence_fields: Array<'date' | 'total' | 'vendor'>;
    keyword_warning: boolean;
    suggest_manual: boolean;
    notes: string | null;
    items?: OcrLineItem[];
}

export interface OcrConfidenceData {
    date: number;
    total: number;
    vendor: number;
}

export interface OcrScanPayload {
    id: number;
    status: OcrScanStatus;
    status_label: string;
    engine: string | null;
    engine_version: string | null;
    receipt_type: ReceiptTypeValue | null;
    is_handwritten: boolean;
    raw_text: string | null;
    result_json: OcrResultData | null;
    confidence_json: OcrConfidenceData | null;
    processing_ms: number | null;
    error: string | null;
    confirmed_transaction_id: number | null;
    created_at: string | null;
    attachments: AttachmentItem[];
}

export interface OcrDraftSummary {
    id: number;
    status: OcrScanStatus;
    status_label: string;
    engine: string | null;
    receipt_type: ReceiptTypeValue | null;
    attachments_count: number;
    vendor: string | null;
    total: number | null;
    created_at: string | null;
}

export interface DuplicateWarning {
    reason: string;
    match_type: 'file_hash' | 'date_amount_counterparty' | string;
    transaction_id: number;
    trx_date: string;
    amount: number;
    counterparty: string | null;
    description: string;
}

export interface CashNegativeWarning {
    is_negative: boolean;
    policy: 'warn' | 'block';
    projected_balance: number;
    min_balance: number;
    message: string | null;
}

export type BudgetPeriodType = 'monthly' | 'yearly';

export interface BudgetRow {
    id: number;
    category_id: number;
    category_name: string;
    category_is_active: boolean;
    budget_amount: number;
    realized_amount: number;
    remaining_amount: number;
    usage_pct: number;
    status: 'ok' | 'warning' | 'exceeded';
    notes: string | null;
}

export interface UnbudgetedRow {
    category_id: number;
    category_name: string;
    realized_amount: number;
}

export interface BudgetSummary {
    period_type: BudgetPeriodType;
    period_key: string;
    period_label: string;
    prev_period_key?: string;
    prev_period_label?: string;
    prev_total_realized?: number;
    prev_budget_count?: number;
    realized_change_pct?: number | null;
    realized_sparkline?: number[];
    total_budget: number;
    total_realized: number;
    total_remaining: number;
    overall_pct: number;
    ok_count?: number;
    warning_count: number;
    exceeded_count: number;
    unbudgeted_count?: number;
    days_in_month?: number | null;
    days_elapsed?: number | null;
    remaining_days?: number | null;
    month_progress_pct?: number | null;
    daily_remaining_allowance?: number | null;
    rows: BudgetRow[];
    unbudgeted: UnbudgetedRow[];
}

export interface AppNotificationItem {
    id: number;
    type: string;
    severity: 'info' | 'success' | 'warning' | 'danger';
    title: string;
    message: string;
    link_url: string | null;
    is_read: boolean;
    read_at: string | null;
    created_at: string | null;
}

export interface NotificationSummary {
    unread_count: number;
    recent: AppNotificationItem[];
}

export type BreadcrumbItemType = BreadcrumbItem;
