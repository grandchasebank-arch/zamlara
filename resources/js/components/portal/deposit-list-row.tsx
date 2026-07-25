import { DepositMethodIcon } from '@/components/portal/deposit-method-icon';
import { StatusBadge } from '@/components/portal/status-badge';
import { cn } from '@/lib/utils';
import { type DepositRow } from '@/types';
import { Link } from '@inertiajs/react';

function formatCreatedAt(value: string | null): string | undefined {
    if (!value) {
        return undefined;
    }

    return new Date(value).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatCreditAmount(amount: string | number): string {
    return `+$${Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
}

interface DepositListRowProps {
    deposit: DepositRow;
    iconSize?: number;
}

/**
 * Two-column deposit row: method + date left, amount + status right.
 */
export function DepositListRow({ deposit, iconSize = 28 }: DepositListRowProps) {
    return (
        <Link
            href={`/deposits/${deposit.id}`}
            className="hover:bg-muted/40 flex min-w-0 items-center gap-3 px-4 py-4 transition-colors sm:px-6"
        >
            <DepositMethodIcon
                icon={deposit.method_icon}
                label={deposit.method_label}
                date={formatCreatedAt(deposit.created_at)}
                size={iconSize}
                className="min-w-0 flex-1"
            />
            <div className="flex shrink-0 flex-col items-end gap-1">
                <p
                    className={cn(
                        'text-sm font-semibold tabular-nums',
                        deposit.status === 'confirmed'
                            ? 'text-green-700 dark:text-green-400'
                            : 'text-foreground',
                    )}
                >
                    {formatCreditAmount(deposit.amount)}
                </p>
                <StatusBadge status={deposit.status} />
            </div>
        </Link>
    );
}

export function DepositList({ deposits, iconSize }: { deposits: DepositRow[]; iconSize?: number }) {
    return (
        <ul className="divide-border divide-y">
            {deposits.map((deposit) => (
                <li key={deposit.id}>
                    <DepositListRow deposit={deposit} iconSize={iconSize} />
                </li>
            ))}
        </ul>
    );
}
