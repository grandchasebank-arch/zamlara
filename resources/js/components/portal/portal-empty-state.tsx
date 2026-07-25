import { EmptyIllustration, type EmptyIllustrationKind } from '@/components/portal/illustrations/empty-illustrations';
import { cn } from '@/lib/utils';
import { type ReactNode } from 'react';

interface PortalEmptyStateProps {
    illustration?: EmptyIllustrationKind;
    /** Short headline above the muted message (optional). */
    title?: string;
    message: string;
    action?: ReactNode;
    className?: string;
}

/**
 * Wise-style empty state: soft geometric illustration + short copy + ≤2 CTAs.
 * Use inside cards/tables; never flood filled product UI.
 */
export function PortalEmptyState({ illustration = 'generic', title, message, action, className }: PortalEmptyStateProps) {
    return (
        <div
            className={cn(
                'flex min-w-0 max-w-full flex-col items-center justify-center gap-3 px-6 py-10 text-center',
                className,
            )}
        >
            <EmptyIllustration kind={illustration} />
            <div className="min-w-0 max-w-sm space-y-1.5">
                {title && <p className="text-foreground text-sm font-medium">{title}</p>}
                <p className="text-muted-foreground text-sm">{message}</p>
            </div>
            {action && <div className="flex max-w-full flex-wrap items-center justify-center gap-2 pt-1">{action}</div>}
        </div>
    );
}
