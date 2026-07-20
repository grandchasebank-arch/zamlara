import { cn } from '@/lib/utils';

interface DefaultBrandMarkProps {
    className?: string;
    /** Square edge length in px (default 38). */
    size?: number;
}

/**
 * Packaged default brand SVG (Simple Icons SpaceX, CC0).
 * Renders in a square box with currentColor — transparent on any background.
 */
export function DefaultBrandMark({ className, size = 38 }: DefaultBrandMarkProps) {
    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 6.8 24 10.4"
            width={size}
            height={size}
            className={cn('text-foreground shrink-0', className)}
            style={{ width: size, height: size }}
            aria-hidden
        >
            <path
                fill="currentColor"
                d="M24 7.417C8.882 8.287 1.89 14.75.321 16.28L0 16.583h2.797C10.356 9.005 21.222 7.663 24 7.417m-17.046 6.35c-.472.321-.945.68-1.398 1.02l2.457 1.796h2.778zM2.948 10.8H.189l3.25 2.381c.473-.321 1.02-.661 1.512-.945Z"
            />
        </svg>
    );
}
