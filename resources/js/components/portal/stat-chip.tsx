import { resolvePortalIcon } from '@/lib/portal-icons';
import { cn } from '@/lib/utils';

const TONE_CLASSES: Record<string, { wrap: string; icon: string }> = {
    primary: {
        wrap: 'from-primary/10 to-background border-primary/20',
        icon: 'bg-primary/15 text-primary',
    },
    green: {
        wrap: 'from-green-50 to-background border-green-100 dark:from-green-950/40 dark:border-green-900',
        icon: 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
    },
    red: {
        wrap: 'from-red-50 to-background border-red-100 dark:from-red-950/40 dark:border-red-900',
        icon: 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
    },
    purple: {
        wrap: 'from-purple-50 to-background border-purple-100 dark:from-purple-950/40 dark:border-purple-900',
        icon: 'bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300',
    },
    gray: {
        wrap: 'from-muted to-background border-border',
        icon: 'bg-muted text-muted-foreground',
    },
};

interface StatChipProps {
    label: string;
    value: string;
    hint?: string;
    tone?: string;
    icon?: string;
    className?: string;
}

export function StatChip({ label, value, hint, tone = 'primary', icon, className }: StatChipProps) {
    const Icon = resolvePortalIcon(icon);
    const tones = TONE_CLASSES[tone] ?? TONE_CLASSES.primary;

    return (
        <div
            className={cn(
                'flex items-center justify-between rounded-xl border bg-gradient-to-r p-4',
                tones.wrap,
                className,
            )}
        >
            <div className="min-w-0 space-y-1">
                <p className="text-muted-foreground text-xs font-medium">{label}</p>
                <p className="truncate text-lg font-semibold tracking-tight">{value}</p>
                {hint && <p className="text-muted-foreground truncate text-xs">{hint}</p>}
            </div>
            <div className={cn('flex size-10 shrink-0 items-center justify-center rounded-full', tones.icon)}>
                <Icon className="size-5" />
            </div>
        </div>
    );
}
