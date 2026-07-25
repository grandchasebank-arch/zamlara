import { Breadcrumbs } from '@/components/breadcrumbs';
import { SiteBrandMark } from '@/components/site-brand-mark';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { type BreadcrumbItem as BreadcrumbItemType } from '@/types';
import { Link } from '@inertiajs/react';
import { type ReactNode } from 'react';

export function AppSidebarHeader({
    breadcrumbs = [],
    actions,
    mobileActions,
}: {
    breadcrumbs?: BreadcrumbItemType[];
    actions?: ReactNode;
    /** Shown in the mobile top bar (e.g. notification bell). Hidden from md+. */
    mobileActions?: ReactNode;
}) {
    return (
        <>
            {mobileActions && (
                <header className="border-border/80 flex h-14 shrink-0 items-center gap-3 border-b bg-background px-4 md:hidden">
                    <Link
                        href="/dashboard"
                        className="flex min-w-0 flex-1 items-center outline-hidden ring-offset-background focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <SiteBrandMark showName={false} iconSize={22} logoClassName="max-w-[9.5rem]" />
                    </Link>
                    <div className="flex shrink-0 items-center gap-1 overflow-visible">{mobileActions}</div>
                </header>
            )}
            <header className="border-sidebar-border/50 hidden h-16 shrink-0 items-center gap-2 border-b px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:flex md:px-4">
                <div className="flex min-w-0 flex-1 items-center gap-2">
                    <SidebarTrigger className="-ml-1 hidden md:inline-flex" />
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
                {actions && <div className="ml-auto flex shrink-0 items-center gap-2">{actions}</div>}
            </header>
        </>
    );
}
