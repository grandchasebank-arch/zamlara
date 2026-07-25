import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface PortalBackLinkProps {
    href: string;
    label: string;
    /** When true, only show below the md breakpoint (tab bar pages use desktop chrome). */
    mobileOnly?: boolean;
    className?: string;
}

/**
 * Escape hatch control. Prefer `PortalLayout` / `PortalPageHeader` `back` prop
 * so the link sits top-left with a centered title.
 */
export function PortalBackLink({ href, label, mobileOnly = false, className }: PortalBackLinkProps) {
    return (
        <Button
            variant="outline"
            size="sm"
            asChild
            className={cn(
                '-ml-2 mb-2 w-fit border-primary/40 text-primary hover:bg-primary/10 hover:text-primary',
                mobileOnly && 'md:hidden',
                className,
            )}
        >
            <Link href={href} prefetch="mount" cacheFor="1m">
                <ArrowLeft className="size-4" />
                {label}
            </Link>
        </Button>
    );
}
