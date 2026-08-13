import { PortalPageHeader, type PortalPageBack } from '@/components/portal/portal-page-header';
import { PortalPageSkeleton } from '@/components/portal/portal-page-skeleton';
import { useDelayedInertiaVisit } from '@/hooks/use-delayed-inertia-visit';
import AppLayout from '@/layouts/app-layout';
import {
    PORTAL_CONTENT_SPACING,
    PORTAL_LAYOUT_DEFAULTS,
    portalContentSpacingStyle,
    resolvePortalMaxWidthClass,
    resolvePortalPageMaxWidth,
    type PortalMaxWidth,
} from '@/layouts/portal/portal-layout-config';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

interface PortalLayoutProps {
    children: React.ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    title?: string;
    description?: string;
    /** Top-left back control; centers the title in a sticky header bar when set */
    back?: PortalPageBack;
    /** Optional control(s) in the page header (top-right) */
    headerActions?: React.ReactNode;
    /** Hide page title on mobile (tab destinations already labeled by the bottom bar) */
    hideTitleOnMobile?: boolean;
    /** Theme page key — resolves max width from config/portal-theme.php layout.pages */
    page?: string;
    maxWidth?: PortalMaxWidth | 'full';
}

export default function PortalLayout({
    children,
    breadcrumbs = [],
    title,
    description,
    back,
    headerActions,
    hideTitleOnMobile = false,
    page,
    maxWidth,
}: PortalLayoutProps) {
    const { portalTheme } = usePage<SharedData>().props;
    const showVisitSkeleton = useDelayedInertiaVisit(120);
    const layout = portalTheme?.layout ?? PORTAL_LAYOUT_DEFAULTS;
    const resolvedMaxWidth =
        maxWidth ?? (page ? resolvePortalPageMaxWidth(page, layout) : undefined) ?? (layout.default_page_max_width as PortalMaxWidth) ?? '7xl';
    const maxWidthClass = resolvedMaxWidth !== 'full' ? resolvePortalMaxWidthClass(resolvedMaxWidth, layout) : undefined;
    const tabDestinations = portalTheme?.mobile_nav?.visible_on_components ?? [];
    const isTabDestination = page != null && tabDestinations.includes(`portal/${page}`);
    const effectiveHideTitleOnMobile = hideTitleOnMobile || (isTabDestination && !back);

    if (back && title) {
        return (
            <AppLayout breadcrumbs={breadcrumbs}>
                <div
                    className="flex h-full min-w-0 max-w-full flex-1 flex-col overflow-x-clip"
                    style={portalContentSpacingStyle(layout)}
                >
                    <PortalPageHeader
                        title={title}
                        description={description}
                        back={back}
                        actions={headerActions}
                    />
                    <div className={cn('flex min-w-0 max-w-full flex-col gap-6 p-4 md:p-6', maxWidthClass)}>
                        {showVisitSkeleton ? <PortalPageSkeleton /> : children}
                    </div>
                </div>
            </AppLayout>
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className={PORTAL_CONTENT_SPACING} style={portalContentSpacingStyle(layout)}>
                {(title || headerActions) && (
                    <PortalPageHeader
                        title={title}
                        description={description}
                        actions={headerActions}
                        hideTitleOnMobile={effectiveHideTitleOnMobile}
                    />
                )}
                <div className={cn('flex min-w-0 max-w-full flex-col gap-6', maxWidthClass)}>
                    {showVisitSkeleton ? <PortalPageSkeleton /> : children}
                </div>
            </div>
        </AppLayout>
    );
}
