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
import { deviceShellDataAttributes, useDeviceShell } from '@/lib/device';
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
    const { visible: showMobileNav } = usePortalMobileNavVisibility();
    const deviceShell = useDeviceShell();

    useInertiaPoll(isPortalShell && Boolean(member), ['unreadNotificationCount'], 15_000);

    return (
        <NotificationsDrawerProvider>
            <div
                id={isPortalShell ? 'portal-shell' : undefined}
                {...(isPortalShell ? deviceShellDataAttributes(deviceShell) : {})}
                className={cn(
                    isPortalShell && 'portal-theme bg-background text-foreground',
                    isPortalShell && deviceShell.standalone && 'portal-standalone',
                )}
            >
                <AppShell variant="sidebar">
                    <AppSidebar />
                    <AppContent variant="sidebar" className="min-w-0 md:pb-0">
                        <div
                            className={cn(
                                'portal-shell-content flex min-h-full min-w-0 max-w-full flex-1 flex-col overflow-x-clip',
                                isPortalShell && showMobileNav && 'portal-shell-content--tab-bar md:pb-0',
                            )}
                        >
                            <AppSidebarHeader
                                breadcrumbs={breadcrumbs}
                                mobileActions={
                                    member && page.component === 'portal/dashboard' ? (
                                        <NotificationBellLink />
                                    ) : undefined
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
                    </AppContent>
                </AppShell>
                {showMobileNav && <PortalMobileNav />}
                {isPortalShell && <NotificationsDrawer />}
            </div>
        </NotificationsDrawerProvider>
    );
}
