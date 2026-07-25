import { cn } from '@/lib/utils';

/** Official SpaceX wordmark aspect (Wikimedia Commons SVG viewBox 400×50). */
const WORDMARK_ASPECT = 400 / 50;

interface DefaultBrandMarkProps {
    className?: string;
    /** Height in px (default 24). Width follows the wordmark aspect ratio. */
    size?: number;
}

/**
 * Packaged default brand SVG (`public/branding/default-mark.svg`).
 * Wide wordmark — `size` is height; dark mode inverts for contrast.
 */
export function DefaultBrandMark({ className, size = 24 }: DefaultBrandMarkProps) {
    const height = size;
    const width = Math.round(size * WORDMARK_ASPECT);

    return (
        <img
            src="/branding/default-mark.svg"
            alt=""
            width={width}
            height={height}
            className={cn('shrink-0 object-contain object-left dark:invert', className)}
            style={{ height, width: 'auto', maxHeight: height }}
            aria-hidden
        />
    );
}
