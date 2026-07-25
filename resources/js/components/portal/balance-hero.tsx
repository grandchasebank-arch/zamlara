import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/portal/status-badge';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';

interface BalanceHeroProps {
    greeting: string;
    memberName?: string | null;
    balanceLabel: string;
    balance: string;
    status?: string | null;
    tier?: string | null;
    primaryCta: { label: string; href: string };
    secondaryCta: { label: string; href: string };
    className?: string;
}

export function BalanceHero({
    greeting,
    memberName,
    balanceLabel,
    balance,
    status,
    tier,
    primaryCta,
    secondaryCta,
    className,
}: BalanceHeroProps) {
    const [visible, setVisible] = useState(true);

    return (
        <div
            className={cn(
                'relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-primary/80 text-primary-foreground shadow-lg',
                className,
            )}
        >
            <div className="relative z-10 space-y-6 p-6">
                <div className="flex items-start justify-between gap-4">
                    <div className="min-w-0">
                        <p className="text-primary-foreground/80 text-sm">{greeting}</p>
                        {memberName && <h2 className="text-xl font-semibold tracking-tight">{memberName}</h2>}
                    </div>
                    {status && (
                        <StatusBadge
                            status={status}
                            className="bg-primary-foreground/15 text-primary-foreground"
                        />
                    )}
                </div>

                <div className="space-y-2">
                    <div className="flex items-center gap-2">
                        <p className="text-primary-foreground/80 text-sm font-medium">{balanceLabel}</p>
                        <button
                            type="button"
                            aria-label={visible ? 'Hide balance' : 'Show balance'}
                            onClick={() => setVisible((value) => !value)}
                            className="text-primary-foreground/80 hover:text-primary-foreground"
                        >
                            {visible ? <Eye className="size-4" /> : <EyeOff className="size-4" />}
                        </button>
                    </div>
                    <p className="text-3xl font-bold tracking-tight">{visible ? balance : '••••••'}</p>
                    {tier && (
                        <div className="bg-primary-foreground/10 inline-flex rounded-lg px-3 py-1.5 text-sm backdrop-blur-sm">
                            {tier}
                        </div>
                    )}
                </div>

                <div className="flex flex-wrap gap-3">
                    <Button asChild variant="secondary" className="bg-card text-primary hover:bg-card/90">
                        <Link href={primaryCta.href}>{primaryCta.label}</Link>
                    </Button>
                    <Button
                        asChild
                        variant="ghost"
                        className="bg-primary/40 text-primary-foreground hover:bg-primary/50 hover:text-primary-foreground"
                    >
                        <Link href={secondaryCta.href}>{secondaryCta.label}</Link>
                    </Button>
                </div>
            </div>
        </div>
    );
}
