import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface PortalPageHeaderProps {
    title: string;
    description?: string;
    /** Optional control(s) aligned to the top-right of the title row */
    actions?: ReactNode;
    className?: string;
}

export function PortalPageHeader({ title, description, actions, className }: PortalPageHeaderProps) {
    return (
        <div className={cn('flex min-w-0 items-start justify-between gap-3', className)}>
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
                {description && <p className="text-muted-foreground text-sm">{description}</p>}
            </div>
            {actions && <div className="flex shrink-0 items-center gap-2 pt-0.5">{actions}</div>}
        </div>
    );
}
