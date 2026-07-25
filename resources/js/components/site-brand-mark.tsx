import { DefaultBrandMark } from '@/components/default-brand-mark';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

interface SiteBrandMarkProps {
    showName?: boolean;
    nameClassName?: string;
    logoClassName?: string;
    className?: string;
    /** Height in px for the brand mark (wordmark uses height; custom uploads stay square). */
    iconSize?: number;
}

/**
 * Brand mark from site settings.
 * Custom uploads render as images; otherwise the packaged default SVG
 * (config/branding.php → public/branding/default-mark.svg).
 */
export function SiteBrandMark({
    showName = true,
    nameClassName,
    logoClassName,
    className,
    iconSize = 24,
}: SiteBrandMarkProps) {
    const { name, siteBranding } = usePage<SharedData>().props;
    const siteName = siteBranding?.site_name ?? name;
    const hasCustomLogo = siteBranding?.has_custom_logo ?? false;
    const logoUrl = siteBranding?.logo_url;

    return (
        <div className={cn('flex min-w-0 items-center gap-2.5', className)}>
            {hasCustomLogo && logoUrl ? (
                <img
                    src={logoUrl}
                    alt={siteName}
                    width={iconSize}
                    height={iconSize}
                    className={cn('shrink-0 object-contain', logoClassName)}
                    style={{ width: iconSize, height: iconSize }}
                />
            ) : (
                <DefaultBrandMark size={iconSize} className={logoClassName} />
            )}
            {showName && (
                <span className={cn('truncate font-semibold leading-none', nameClassName ?? 'text-sm')}>{siteName}</span>
            )}
        </div>
    );
}
