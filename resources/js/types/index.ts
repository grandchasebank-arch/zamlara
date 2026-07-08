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
    tier: string;
    status: string;
    role: string;
    clearance: string;
    title: string | null;
    location: string | null;
    member_since: string | null;
    avatar_url: string | null;
    display_level: string;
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
    amount_paid: string | number;
    total_amount: string | number;
    can_cancel?: boolean;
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
    unread: boolean;
    created_at: string | null;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    member: MemberProfile | null;
    featureFlags: Record<string, boolean>;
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
