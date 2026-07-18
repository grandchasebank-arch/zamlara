import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { PortalMobileNav } from '@/components/portal/portal-mobile-nav';
import { Button } from '@/components/ui/button';
import { PORTAL_LAYOUT_DEFAULTS } from '@/layouts/portal/portal-layout-config';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

export default function AppSidebarLayout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    const page = usePage<SharedData>();
    const { featureFlags, member, portalTheme } = page.props;
    const showUpgradeCta = Boolean(featureFlags?.floating_upgrade_cta && member);
    const isPortalShell =
        page.component.startsWith('portal/') || page.component.startsWith('settings/');
    const clearance = portalTheme?.layout?.mobile_nav_clearance ?? PORTAL_LAYOUT_DEFAULTS.mobile_nav_clearance;

    return (
        <div className={cn(isPortalShell && 'portal-theme bg-background text-foreground')}>
            <AppShell variant="sidebar">
                <AppSidebar />
                <AppContent variant="sidebar" className="min-w-0 md:pb-0">
                    <div
                        className={cn(
                            'flex min-h-full min-w-0 max-w-full flex-1 flex-col overflow-x-clip',
                            isPortalShell && 'pb-[var(--portal-shell-clearance)] md:pb-0',
                        )}
                        style={
                            isPortalShell
                                ? ({ ['--portal-shell-clearance' as string]: clearance } as React.CSSProperties)
                                : undefined
                        }
                    >
                        <AppSidebarHeader
                            breadcrumbs={breadcrumbs}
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
                    <PortalMobileNav />
                </AppContent>
            </AppShell>
        </div>
    );
}
