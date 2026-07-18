import { resolvePortalIcon } from '@/lib/portal-icons';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

const TONE_CLASSES: Record<string, string> = {
    primary: 'from-primary/10 to-primary/5 border-primary/20 hover:border-primary/40',
    green: 'from-green-50 to-green-100/60 border-green-200 hover:border-green-300 dark:from-green-950/50 dark:to-green-900/30 dark:border-green-800',
    purple: 'from-purple-50 to-purple-100/60 border-purple-200 hover:border-purple-300 dark:from-purple-950/50 dark:to-purple-900/30 dark:border-purple-800',
    gray: 'from-muted to-muted/40 border-border hover:border-muted-foreground/30',
    red: 'from-red-50 to-red-100/60 border-red-200 hover:border-red-300',
};

interface QuickActionTileProps {
    label: string;
    description?: string;
    href: string;
    icon?: string;
    tone?: string;
    className?: string;
}

export function QuickActionTile({ label, description, href, icon, tone = 'primary', className }: QuickActionTileProps) {
    const Icon = resolvePortalIcon(icon);

    return (
        <Link
            href={href}
            className={cn(
                'flex flex-col gap-3 rounded-xl border bg-gradient-to-br p-4 transition-colors',
                TONE_CLASSES[tone] ?? TONE_CLASSES.primary,
                className,
            )}
        >
            <span className="bg-card flex size-12 items-center justify-center rounded-full shadow-sm">
                <Icon className="text-primary size-5" />
            </span>
            <div className="space-y-0.5">
                <p className="text-sm font-semibold">{label}</p>
                {description && <p className="text-muted-foreground text-xs">{description}</p>}
            </div>
        </Link>
    );
}
