import { isNavItemActive } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Bell, FileUp, LayoutGrid, User, type LucideIcon } from 'lucide-react';

interface MobileNavItem {
    title: string;
    url: string;
    icon: LucideIcon;
}

function buildMobileNavItems(featureFlags: Record<string, boolean>, hasMember: boolean): MobileNavItem[] {
    if (!hasMember) {
        return [{ title: 'Home', url: '/dashboard', icon: LayoutGrid }];
    }

    const items: MobileNavItem[] = [
        { title: 'Home', url: '/dashboard', icon: LayoutGrid },
        { title: 'Upgrades', url: '/upgrades', icon: ArrowUpRight },
    ];

    if (featureFlags.receipt_upload) {
        items.push({ title: 'Receipts', url: '/receipts', icon: FileUp });
    }

    items.push({ title: 'Profile', url: '/profile', icon: User }, { title: 'Alerts', url: '/notifications', icon: Bell });

    return items;
}

export function PortalMobileNav() {
    const page = usePage<SharedData>();
    const { featureFlags, member, unreadNotificationCount } = page.props;
    const items = buildMobileNavItems(featureFlags ?? {}, member !== null);

    return (
        <nav
            aria-label="Mobile navigation"
            className="bg-background fixed right-0 bottom-0 left-0 z-50 flex h-16 items-center justify-around border-t px-2 pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            {items.map((item) => {
                const Icon = item.icon;
                const isActive = isNavItemActive(page.url, item.url);
                const showUnread = item.url === '/notifications' && unreadNotificationCount > 0;

                return (
                    <Link
                        key={item.url}
                        href={item.url}
                        className={cn(
                            'relative flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 py-1 text-[10px] font-medium',
                            isActive ? 'text-foreground' : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        <Icon className={cn('size-5', isActive && 'text-primary')} />
                        <span className="truncate">{item.title}</span>
                        {showUnread && (
                            <span className="bg-primary text-primary-foreground absolute top-0 right-1/4 flex size-4 items-center justify-center rounded-full text-[9px]">
                                {unreadNotificationCount > 9 ? '9+' : unreadNotificationCount}
                            </span>
                        )}
                    </Link>
                );
            })}
        </nav>
    );
}
