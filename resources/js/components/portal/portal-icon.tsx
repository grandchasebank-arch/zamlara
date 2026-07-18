import { cn } from '@/lib/utils';
import { Icon } from '@iconify/react';

interface PortalIconProps {
    icon: string;
    className?: string;
    /** Pixel size — defaults to 20 */
    size?: number;
}

/**
 * Renders an Iconify icon by string name (e.g. cryptocurrency-color:usdt).
 * Do not force text-* color on brand icons — they ship with real colors.
 */
export function PortalIcon({ icon, className, size = 20 }: PortalIconProps) {
    if (!icon) {
        return null;
    }

    return <Icon icon={icon} width={size} height={size} className={cn('shrink-0', className)} aria-hidden />;
}
