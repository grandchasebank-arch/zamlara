import { PortalPageHeader } from '@/components/portal/portal-page-header';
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
    /** Theme page key — resolves max width from config/portal-theme.php layout.pages */
    page?: string;
    maxWidth?: PortalMaxWidth | 'full';
}

export default function PortalLayout({
    children,
    breadcrumbs = [],
    title,
    description,
    page,
    maxWidth,
}: PortalLayoutProps) {
    const { portalTheme } = usePage<SharedData>().props;
    const layout = portalTheme?.layout ?? PORTAL_LAYOUT_DEFAULTS;
    const resolvedMaxWidth =
        maxWidth ?? (page ? resolvePortalPageMaxWidth(page, layout) : undefined) ?? (layout.default_page_max_width as PortalMaxWidth) ?? '7xl';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className={PORTAL_CONTENT_SPACING} style={portalContentSpacingStyle(layout)}>
                {title && <PortalPageHeader title={title} description={description} />}
                <div
                    className={cn(
                        'flex min-w-0 max-w-full flex-col gap-6',
                        resolvedMaxWidth !== 'full' && resolvePortalMaxWidthClass(resolvedMaxWidth, layout),
                    )}
                >
                    {children}
                </div>
            </div>
        </AppLayout>
    );
}
