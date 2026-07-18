import {
    ArrowUpRight,
    Bell,
    FileUp,
    Grid3x3,
    LayoutGrid,
    Settings,
    Shield,
    Sparkles,
    User,
    Wallet,
    type LucideIcon,
} from 'lucide-react';

const PORTAL_ICONS: Record<string, LucideIcon> = {
    'arrow-up-right': ArrowUpRight,
    bell: Bell,
    'file-up': FileUp,
    grid: Grid3x3,
    'layout-grid': LayoutGrid,
    settings: Settings,
    shield: Shield,
    sparkles: Sparkles,
    user: User,
    wallet: Wallet,
};

const NOTIFICATION_KIND_ICONS: Record<string, LucideIcon> = {
    upgrade: ArrowUpRight,
    receipt: FileUp,
    deposit: Wallet,
    system: Bell,
};

export function resolvePortalIcon(name: string | undefined | null, fallback: LucideIcon = LayoutGrid): LucideIcon {
    if (!name) {
        return fallback;
    }

    return PORTAL_ICONS[name] ?? fallback;
}

export function resolveNotificationKindIcon(kind: string | undefined | null): LucideIcon {
    if (!kind) {
        return Bell;
    }

    return NOTIFICATION_KIND_ICONS[kind.toLowerCase()] ?? Bell;
}
