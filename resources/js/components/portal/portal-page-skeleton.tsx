import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

interface PortalPageSkeletonProps {
    /** Approximate list rows to mirror common portal tables/cards. */
    rows?: number;
    className?: string;
}

/**
 * Placeholder layout shown during Inertia GET navigations that take longer than
 * the delayed-visit threshold — known structure, not a spinner.
 */
export function PortalPageSkeleton({ rows = 5, className }: PortalPageSkeletonProps) {
    return (
        <div className={cn('space-y-6', className)} aria-busy="true" aria-live="polite">
            <div className="space-y-3">
                <Skeleton className="h-24 w-full rounded-xl" />
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Skeleton className="h-16 rounded-lg" />
                    <Skeleton className="h-16 rounded-lg" />
                    <Skeleton className="h-16 rounded-lg" />
                    <Skeleton className="h-16 rounded-lg" />
                </div>
            </div>

            <div className="overflow-hidden rounded-xl border">
                <div className="bg-muted/30 space-y-1 border-b px-4 py-4">
                    <Skeleton className="h-4 w-40" />
                    <Skeleton className="h-3 w-56" />
                </div>
                <ul className="divide-border divide-y">
                    {Array.from({ length: rows }, (_, index) => (
                        <li key={index} className="flex items-center gap-3 px-4 py-3.5">
                            <Skeleton className="size-9 shrink-0 rounded-full" />
                            <div className="min-w-0 flex-1 space-y-2">
                                <Skeleton className="h-3.5 w-2/5 max-w-48" />
                                <Skeleton className="h-3 w-3/5 max-w-72" />
                            </div>
                            <Skeleton className="h-5 w-16 shrink-0 rounded-full" />
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}
