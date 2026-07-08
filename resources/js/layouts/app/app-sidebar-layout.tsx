import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { Button } from '@/components/ui/button';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

export default function AppSidebarLayout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    const { featureFlags, member } = usePage<SharedData>().props;
    const showFloatingUpgrade = Boolean(featureFlags?.floating_upgrade_cta && member);

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
                {showFloatingUpgrade && (
                    <Button asChild size="lg" className="fixed bottom-6 right-6 z-50 shadow-lg">
                        <Link href="/upgrades">
                            <ArrowUpRight className="size-4" />
                            Upgrade
                        </Link>
                    </Button>
                )}
            </AppContent>
        </AppShell>
    );
}
