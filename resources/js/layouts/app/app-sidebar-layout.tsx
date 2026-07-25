import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { NotificationBellLink } from '@/components/portal/notification-bell-link';
import { NotificationsDrawer } from '@/components/portal/notifications-drawer';
import { NotificationsDrawerProvider } from '@/components/portal/notifications-drawer-context';
import { PortalMobileNav } from '@/components/portal/portal-mobile-nav';
import { Button } from '@/components/ui/button';
import { useInertiaPoll } from '@/hooks/use-inertia-poll';
import { usePortalMobileNavVisibility } from '@/lib/portal-mobile-nav';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

export default function AppSidebarLayout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    const page = usePage<SharedData>();
    const { featureFlags, member } = page.props;
    const showUpgradeCta = Boolean(featureFlags?.floating_upgrade_cta && member);
    const isPortalShell =
        page.component.startsWith('portal/') || page.component.startsWith('settings/');
    const { visible: showMobileNav, clearance } = usePortalMobileNavVisibility();

    useInertiaPoll(isPortalShell && Boolean(member), ['unreadNotificationCount'], 15_000);

    return (
        <NotificationsDrawerProvider>
            <div className={cn(isPortalShell && 'portal-theme bg-background text-foreground')}>
                <AppShell variant="sidebar">
                    <AppSidebar />
                    <AppContent variant="sidebar" className="min-w-0 md:pb-0">
                        <div
                            className={cn(
                                'flex min-h-full min-w-0 max-w-full flex-1 flex-col overflow-x-clip',
                                isPortalShell && showMobileNav && 'pb-[var(--portal-shell-clearance)] md:pb-0',
                            )}
                            style={
                                isPortalShell && showMobileNav
                                    ? ({ ['--portal-shell-clearance' as string]: clearance } as React.CSSProperties)
                                    : undefined
                            }
                        >
                            <AppSidebarHeader
                                breadcrumbs={breadcrumbs}
                                mobileActions={
                                    isPortalShell && member && showMobileNav ? <NotificationBellLink /> : undefined
                                }
                                actions={
                                    showUpgradeCta ? (
                                        <Button asChild size="sm" className="hidden md:inline-flex">
                                            <Link href="/upgrades">
                                                <ArrowUpRight className="size-4" />
                                                Upgrade
                                            </Link>
                                        </Button>
                                    ) : undefined
                                }
                            />
                            {children}
                        </div>
                        {showMobileNav && <PortalMobileNav />}
                    </AppContent>
                </AppShell>
                {isPortalShell && <NotificationsDrawer />}
            </div>
        </NotificationsDrawerProvider>
    );
}
