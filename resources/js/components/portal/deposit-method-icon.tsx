import { PortalIcon } from '@/components/portal/portal-icon';
import { cn } from '@/lib/utils';

interface DepositMethodIconProps {
    /** Iconify icon name from the deposit payload (`method_icon`) */
    icon: string;
    /** Method label (`method_label`) */
    label: string;
    /** Optional formatted date shown under the name */
    date?: string;
    size?: number;
    className?: string;
}

/**
 * Default way to show a deposit's payment method: brand icon with the
 * method name beside it and an optional date under the name.
 */
export function DepositMethodIcon({ icon, label, date, size = 22, className }: DepositMethodIconProps) {
    return (
        <span className={cn('flex min-w-0 items-center gap-2.5', className)}>
            <PortalIcon icon={icon} size={size} />
            <span className="min-w-0">
                <span className="block truncate text-sm font-medium">{label}</span>
                {date && <span className="text-muted-foreground block truncate text-xs">{date}</span>}
            </span>
        </span>
    );
}
