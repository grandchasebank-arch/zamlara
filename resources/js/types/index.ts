import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface MemberProfile {
    id: string;
    email: string;
    name: string;
    first_name: string;
    last_name: string;
    tier: string;
    status: string;
    role: string;
    clearance: string;
    title: string | null;
    location: string | null;
    member_since: string | null;
    avatar_url: string | null;
    display_level: string;
    wallet_balance?: string | number;
    badge_id: string | null;
    badge: Record<string, unknown> | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface UpgradeRequestRow {
    id: string;
    from_tier: string;
    to_tier: string;
    status: string;
    funded_amount: string | number;
    tier_price: string | number;
    shortfall: string | number;
    fully_funded?: boolean;
    can_cancel?: boolean;
}

export interface DepositRow {
    id: string;
    amount: string | number;
    method: string;
    method_label: string;
    method_icon: string;
    reference: string | null;
    status: string;
    created_at: string | null;
}

export interface PaymentMethodOption {
    value: string;
    label: string;
    icon?: string;
    description?: string;
    reference_label: string;
    reference_required: boolean;
    instructions?: string;
    pay_to?: Array<{ label: string; value: string; copyable?: boolean }>;
}

export interface ReceiptRow {
    id: string;
    amount_claimed: string | number;
    status: string;
    submitted_at: string | null;
    upgrade_to_tier?: string | null;
}

export interface UploadableRequest {
    id: string;
    label: string;
}

export interface NotificationRow {
    id: string;
    title: string;
    message: string;
    kind: string;
    icon?: string | null;
    unread: boolean;
    created_at: string | null;
}

export interface PortalThemeNavItem {
    key: string;
    title?: string;
    label?: string;
    description?: string;
    url?: string;
    href?: string;
    icon: string;
    placement?: 'bar-left' | 'bar-right' | 'menu';
    tone?: string;
}

export interface PortalThemeLayout {
    max_width: string;
    max_width_class: string;
    sidebar_width: string;
    content_padding: string;
    mobile_nav_clearance: string;
    card_radius: string;
    default_page_max_width: string;
    pages?: Record<string, string>;
}

export interface PortalThemeConfig {
    colors: Record<string, string>;
    typography: { font_family: string };
    layout: PortalThemeLayout;
    mobile_nav: {
        variant: string;
        fab_icon: string;
        /** Inertia components that show the mobile bottom bar; others are focused views. */
        visible_on_components?: string[];
        items: PortalThemeNavItem[];
    };
    dashboard: {
        hero: {
            balance_label: string;
            greeting_prefix: string;
            primary_cta: { label: string; href: string };
            secondary_cta: { label: string; href: string };
        };
        stats: Array<{ key: string; label: string; tone: string; icon: string }>;
        quick_actions: PortalThemeNavItem[];
        quick_actions_title: string;
        quick_actions_subtitle: string;
    };
}

export interface SiteBrandingConfig {
    site_name: string;
    site_tagline: string | null;
    logo_url: string | null;
    default_icon: string;
    has_custom_logo: boolean;
    company_name: string;
    company_address: string | null;
    company_phone: string | null;
    company_website: string | null;
    support_email: string | null;
}

export interface SharedData {
    name: string;
    siteBranding: SiteBrandingConfig;
    locale: string;
    supportedLocales: string[];
    quote: { message: string; author: string };
    auth: Auth;
    member: MemberProfile | null;
    featureFlags: Record<string, boolean>;
    portalTheme: PortalThemeConfig;
    unreadNotificationCount: number;
    flash: {
        success: string | null;
        error: string | null;
    };
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
}
