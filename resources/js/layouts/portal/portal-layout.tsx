import { PortalPageHeader } from '@/components/portal/portal-page-header';
import AppLayout from '@/layouts/app-layout';
import { PORTAL_CONTENT_SPACING, PORTAL_MAX_WIDTHS, type PortalMaxWidth } from '@/layouts/portal/portal-layout-config';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';

interface PortalLayoutProps {
    children: React.ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    title?: string;
    description?: string;
    maxWidth?: PortalMaxWidth;
}

export default function PortalLayout({
    children,
    breadcrumbs = [],
    title,
    description,
    maxWidth = 'full',
}: PortalLayoutProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className={PORTAL_CONTENT_SPACING}>
                {title && <PortalPageHeader title={title} description={description} />}
                <div className={cn(maxWidth !== 'full' && PORTAL_MAX_WIDTHS[maxWidth])}>{children}</div>
            </div>
        </AppLayout>
    );
}
