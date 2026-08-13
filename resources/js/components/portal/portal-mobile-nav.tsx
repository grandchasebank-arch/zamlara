import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { resolvePortalIcon } from '@/lib/portal-icons';
import { isNavItemActive } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { type PortalThemeNavItem, type SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

const TONE_TILE: Record<string, string> = {
    primary: 'from-primary/10 to-primary/5 border-primary/20 text-primary',
    green: 'from-green-50 to-green-100/50 border-green-200 text-green-600 dark:from-green-950 dark:to-green-900/40 dark:border-green-800',
    purple: 'from-purple-50 to-purple-100/50 border-purple-200 text-purple-600 dark:from-purple-950 dark:to-purple-900/40 dark:border-purple-800',
    gray: 'from-muted to-muted/50 border-border text-muted-foreground',
    red: 'from-red-50 to-red-100/50 border-red-200 text-red-600',
    secondary: 'from-[color:var(--portal-secondary)]/10 to-[color:var(--portal-secondary)]/5 border-[color:var(--portal-secondary)]/30 text-[color:var(--portal-secondary)]',
    accent: 'from-[color:var(--portal-accent)]/10 to-[color:var(--portal-accent)]/5 border-[color:var(--portal-accent)]/30 text-[color:var(--portal-accent)]',
};

function NavLink({
    item,
    active,
    pending = false,
    compact = false,
    onNavigate,
}: {
    item: PortalThemeNavItem;
    active: boolean;
    /** True while this tab’s visit is in flight */
    pending?: boolean;
    compact?: boolean;
    onNavigate?: (href: string) => void;
}) {
    const { t } = useTranslation('portal');
    const Icon = resolvePortalIcon(item.icon);
    const href = item.url ?? item.href ?? '#';
    const label = t(`nav.${item.key}`, { defaultValue: item.title ?? item.label ?? item.key });

    return (
        <Link
            href={href}
            prefetch="mount"
            cacheFor="1m"
            aria-current={active ? 'page' : undefined}
            aria-busy={pending || undefined}
            onClick={() => onNavigate?.(href)}
            className={cn(
                'relative flex min-w-0 flex-1 flex-col items-center justify-center gap-0.5 px-1 py-0.5 text-[10px] font-medium transition-colors active:scale-95',
                active || pending ? 'text-primary' : 'text-muted-foreground hover:text-foreground',
                !compact && 'flex-none',
            )}
        >
            <span
                className={cn(
                    'flex size-9 items-center justify-center rounded-full transition-colors',
                    active || pending ? 'bg-primary/10' : 'bg-transparent',
                    pending && 'ring-primary/40 animate-pulse ring-2',
                )}
            >
                <Icon className={cn('size-5', pending && 'opacity-80')} />
            </span>
            <span className="truncate">{label}</span>
        </Link>
    );
}

export function PortalMobileNav() {
    const { t } = useTranslation('portal');
    const page = usePage<SharedData>();
    const { portalTheme, unreadNotificationCount } = page.props;
    const [menuOpen, setMenuOpen] = useState(false);
    /** Optimistic destination so the tab lights up before Inertia finishes. */
    const [pendingHref, setPendingHref] = useState<string | null>(null);

    useEffect(() => {
        if (pendingHref && isNavItemActive(page.url, pendingHref)) {
            setPendingHref(null);
        }
    }, [page.url, pendingHref]);

    useEffect(() => {
        const clearPending = () => setPendingHref(null);
        const removeFinish = router.on('finish', clearPending);
        const removeCancel = router.on('cancel', clearPending);
        const removeError = router.on('error', clearPending);

        return () => {
            removeFinish();
            removeCancel();
            removeError();
        };
    }, []);

    const highlightUrl = pendingHref ?? page.url;

    const markNavigating = (href: string) => {
        if (!isNavItemActive(page.url, href)) {
            setPendingHref(href);
        }
    };

    const variant = portalTheme?.mobile_nav?.variant ?? 'fab';
    const items = portalTheme?.mobile_nav?.items ?? [];
    const FabIcon = resolvePortalIcon(portalTheme?.mobile_nav?.fab_icon ?? 'grid');

    const left = items.filter((item) => item.placement === 'bar-left');
    const right = items.filter((item) => item.placement === 'bar-right');
    const menuItems = items.filter((item) => item.placement === 'menu');

    if (variant === 'flat') {
        return (
            <nav
                aria-label={t('nav.mobile')}
                className="portal-mobile-nav bg-background fixed inset-x-0 bottom-0 z-50 touch-manipulation border-t md:hidden"
            >
                <div className="portal-mobile-nav__inner flex items-center justify-around px-2">
                    {items.map((item) => {
                        const href = item.url ?? item.href ?? '#';
                        const active = isNavItemActive(highlightUrl, href);
                        const pending = pendingHref !== null && isNavItemActive(pendingHref, href);
                        const showUnread = href === '/notifications' && unreadNotificationCount > 0;

                        return (
                            <div key={item.key} className="relative flex flex-1">
                                <NavLink
                                    item={item}
                                    active={active}
                                    pending={pending}
                                    compact
                                    onNavigate={markNavigating}
                                />
                                {showUnread && (
                                    <span className="bg-primary text-primary-foreground absolute top-0 right-1/4 flex size-4 items-center justify-center rounded-full text-[9px]">
                                        {unreadNotificationCount > 9 ? '9+' : unreadNotificationCount}
                                    </span>
                                )}
                            </div>
                        );
                    })}
                </div>
            </nav>
        );
    }

    return (
        <>
            <nav
                aria-label={t('nav.mobile')}
                className="portal-mobile-nav fixed right-0 bottom-0 left-0 z-50 md:hidden"
            >
                <div className="border-border bg-card mx-2 mb-1 rounded-t-3xl border-t shadow-lg">
                    <div className="relative flex items-center justify-between px-4 py-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                        <div className="flex flex-1 items-center justify-around">
                            {left.map((item) => {
                                const href = item.url ?? item.href ?? '#';

                                return (
                                    <NavLink
                                        key={item.key}
                                        item={item}
                                        active={isNavItemActive(highlightUrl, href)}
                                        pending={pendingHref !== null && isNavItemActive(pendingHref, href)}
                                        onNavigate={markNavigating}
                                    />
                                );
                            })}
                        </div>

                        <div className="relative mx-2 flex w-16 shrink-0 justify-center">
                            <button
                                type="button"
                                aria-label={t('nav.openMenu')}
                                onClick={() => setMenuOpen(true)}
                                className="absolute top-0 left-1/2 flex size-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-4 border-card bg-gradient-to-r from-primary to-primary/80 text-primary-foreground shadow-lg active:scale-95"
                            >
                                <FabIcon className="size-8" />
                            </button>
                        </div>

                        <div className="flex flex-1 items-center justify-around">
                            {right.map((item) => {
                                const href = item.url ?? item.href ?? '#';
                                const showUnread = href === '/notifications' && unreadNotificationCount > 0;

                                return (
                                    <div key={item.key} className="relative">
                                        <NavLink
                                            item={item}
                                            active={isNavItemActive(highlightUrl, href)}
                                            pending={pendingHref !== null && isNavItemActive(pendingHref, href)}
                                            onNavigate={markNavigating}
                                        />
                                        {showUnread && (
                                            <span className="bg-primary text-primary-foreground absolute top-0 right-0 flex size-4 items-center justify-center rounded-full text-[9px]">
                                                {unreadNotificationCount > 9 ? '9+' : unreadNotificationCount}
                                            </span>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </div>
            </nav>

            <Sheet open={menuOpen} onOpenChange={setMenuOpen}>
                <SheetContent side="bottom" className="portal-sheet-content rounded-t-2xl">
                    <SheetHeader>
                        <SheetTitle>{t('nav.menu')}</SheetTitle>
                    </SheetHeader>
                    <div className="mt-4 grid grid-cols-3 gap-3">
                        {menuItems.map((item) => {
                            const Icon = resolvePortalIcon(item.icon);
                            const href = item.url ?? item.href ?? '#';
                            const label = t(`nav.${item.key}`, { defaultValue: item.title ?? item.label ?? item.key });
                            const toneKey = item.tone ?? 'primary';
                            const tone = TONE_TILE[toneKey] ?? TONE_TILE.primary;

                            return (
                                <Link
                                    key={item.key}
                                    href={href}
                                    prefetch="mount"
                                    cacheFor="1m"
                                    onClick={() => {
                                        setMenuOpen(false);
                                        markNavigating(href);
                                    }}
                                    className={cn(
                                        'flex aspect-square flex-col items-center justify-center gap-2 rounded-xl border bg-gradient-to-br p-3 text-center active:scale-95',
                                        tone,
                                    )}
                                >
                                    <span className="bg-card flex size-10 items-center justify-center rounded-full shadow-sm">
                                        <Icon className="size-5" />
                                    </span>
                                    <span className="text-foreground text-xs font-medium">{label}</span>
                                </Link>
                            );
                        })}
                    </div>
                </SheetContent>
            </Sheet>
        </>
    );
}
