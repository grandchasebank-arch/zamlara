import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { PortalMobileNav } from '@/components/portal/portal-mobile-nav';
import { Button } from '@/components/ui/button';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

export default function AppSidebarLayout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    const { featureFlags, member } = usePage<SharedData>().props;
    const showUpgradeCta = Boolean(featureFlags?.floating_upgrade_cta && member);

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="pb-16 md:pb-0">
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
                <PortalMobileNav />
            </AppContent>
        </AppShell>
    );
}
