import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { type BreadcrumbItem as BreadcrumbItemType } from '@/types';
import { type ReactNode } from 'react';

export function AppSidebarHeader({
    breadcrumbs = [],
    actions,
    mobileActions,
}: {
    breadcrumbs?: BreadcrumbItemType[];
    actions?: ReactNode;
    /** Mobile top bar actions (e.g. notification bell). Hidden from md+. */
    mobileActions?: ReactNode;
}) {
    return (
        <>
            {mobileActions && (
                <header className="portal-mobile-top-bar sticky top-0 z-20 flex min-h-14 shrink-0 items-center justify-end bg-background/95 px-4 backdrop-blur-md supports-backdrop-filter:bg-background/80 md:hidden">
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
