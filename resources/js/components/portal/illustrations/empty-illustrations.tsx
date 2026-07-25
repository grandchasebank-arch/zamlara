import { cn } from '@/lib/utils';
import { type ReactElement, type ReactNode } from 'react';

export type EmptyIllustrationKind = 'deposits' | 'upgrades' | 'receipts' | 'notifications' | 'generic';

interface IllustrationProps {
    className?: string;
}

/** Soft geometric object art — sky/teal tokens, no people, themeable for dark mode. */
function SvgShell({ className, children, label }: IllustrationProps & { children: ReactNode; label: string }) {
    return (
        <svg
            viewBox="0 0 120 96"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            className={cn('text-primary size-28 max-w-full', className)}
            aria-hidden
            role="img"
        >
            <title>{label}</title>
            {children}
        </svg>
    );
}

export function DepositsIllustration({ className }: IllustrationProps) {
    return (
        <SvgShell className={className} label="Empty wallet">
            <rect x="22" y="28" width="76" height="48" rx="10" className="fill-primary/10 stroke-primary/40" strokeWidth="1.75" />
            <path d="M22 44h76" className="stroke-primary/25" strokeWidth="1.5" />
            <rect x="30" y="52" width="28" height="10" rx="3" className="fill-primary/20" />
            <circle cx="86" cy="36" r="14" className="fill-background stroke-primary/50" strokeWidth="1.75" />
            <circle cx="86" cy="36" r="8" className="fill-primary/15 stroke-primary/40" strokeWidth="1.25" />
            <path d="M86 31v10M81 36h10" className="stroke-primary" strokeWidth="1.5" strokeLinecap="round" />
        </SvgShell>
    );
}

export function UpgradesIllustration({ className }: IllustrationProps) {
    return (
        <SvgShell className={className} label="Empty tier steps">
            <rect x="18" y="58" width="28" height="22" rx="6" className="fill-muted stroke-border" strokeWidth="1.5" />
            <rect x="46" y="42" width="28" height="38" rx="6" className="fill-primary/10 stroke-primary/35" strokeWidth="1.5" />
            <rect x="74" y="24" width="28" height="56" rx="6" className="fill-primary/20 stroke-primary/50" strokeWidth="1.75" />
            <circle cx="88" cy="40" r="6" className="fill-background stroke-primary" strokeWidth="1.5" />
            <path d="M88 37.5v5M85.5 40h5" className="stroke-primary" strokeWidth="1.25" strokeLinecap="round" />
        </SvgShell>
    );
}

export function ReceiptsIllustration({ className }: IllustrationProps) {
    return (
        <SvgShell className={className} label="Empty document">
            <path
                d="M38 18h32l18 18v42a8 8 0 0 1-8 8H38a8 8 0 0 1-8-8V26a8 8 0 0 1 8-8Z"
                className="fill-primary/10 stroke-primary/40"
                strokeWidth="1.75"
                strokeLinejoin="round"
            />
            <path d="M70 18v16a4 4 0 0 0 4 4h16" className="stroke-primary/40" strokeWidth="1.75" strokeLinejoin="round" />
            <path d="M44 52h32M44 62h22" className="stroke-muted-foreground/40" strokeWidth="1.5" strokeLinecap="round" />
            <circle cx="78" cy="70" r="14" className="fill-background stroke-primary/50" strokeWidth="1.75" />
            <path d="M72 70.5l4 4 8-9" className="stroke-primary" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" />
        </SvgShell>
    );
}

export function NotificationsIllustration({ className }: IllustrationProps) {
    return (
        <SvgShell className={className} label="Empty notifications">
            <path
                d="M60 22c-12 0-22 9.5-22 21v12l-6 8h56l-6-8V43c0-11.5-10-21-22-21Z"
                className="fill-primary/10 stroke-primary/40"
                strokeWidth="1.75"
                strokeLinejoin="round"
            />
            <path d="M52 74a8 8 0 0 0 16 0" className="stroke-primary/50" strokeWidth="1.75" strokeLinecap="round" />
            <circle cx="60" cy="18" r="4" className="fill-primary/20 stroke-primary/45" strokeWidth="1.25" />
        </SvgShell>
    );
}

export function GenericIllustration({ className }: IllustrationProps) {
    return (
        <SvgShell className={className} label="Empty state">
            <rect x="28" y="22" width="64" height="52" rx="10" className="fill-primary/10 stroke-primary/35" strokeWidth="1.75" />
            <circle cx="48" cy="42" r="8" className="fill-background stroke-primary/40" strokeWidth="1.5" />
            <path d="M62 38h22M62 48h16" className="stroke-muted-foreground/35" strokeWidth="1.5" strokeLinecap="round" />
            <path d="M36 62h48" className="stroke-primary/25" strokeWidth="1.5" strokeLinecap="round" />
        </SvgShell>
    );
}

const ILLUSTRATIONS: Record<EmptyIllustrationKind, (props: IllustrationProps) => ReactElement> = {
    deposits: DepositsIllustration,
    upgrades: UpgradesIllustration,
    receipts: ReceiptsIllustration,
    notifications: NotificationsIllustration,
    generic: GenericIllustration,
};

export function EmptyIllustration({ kind, className }: { kind: EmptyIllustrationKind; className?: string }) {
    const Illustration = ILLUSTRATIONS[kind];

    return <Illustration className={className} />;
}
