import { cn } from '@/lib/utils';

const toneClasses = {
    success: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
    warning: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950 dark:text-yellow-300',
    danger: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
    neutral: 'bg-muted text-muted-foreground',
} as const;

function toneForStatus(status: string): keyof typeof toneClasses {
    const normalized = status.toLowerCase();

    if (['active', 'approved', 'accepted'].some((key) => normalized.includes(key))) {
        return 'success';
    }

    if (['pending', 'review', 'awaiting', 'submitted', 'partially'].some((key) => normalized.includes(key))) {
        return 'warning';
    }

    if (['rejected', 'inactive', 'cancelled'].some((key) => normalized.includes(key))) {
        return 'danger';
    }

    return 'neutral';
}

export function formatPortalStatus(status: string): string {
    return status
        .toLowerCase()
        .split('_')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

interface StatusBadgeProps {
    status: string;
    className?: string;
}

export function StatusBadge({ status, className }: StatusBadgeProps) {
    return (
        <span className={cn('inline-flex rounded-full px-2 py-0.5 text-xs font-semibold', toneClasses[toneForStatus(status)], className)}>
            {formatPortalStatus(status)}
        </span>
    );
}
