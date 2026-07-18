import { StatusBadge } from '@/components/portal/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useInertiaPoll } from '@/hooks/use-inertia-poll';
import PortalLayout from '@/layouts/portal/portal-layout';
import { cn } from '@/lib/utils';
import { type DepositRow, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowDownToLine, ArrowLeftRight, Plus, Wallet } from 'lucide-react';

interface DepositsProps {
    walletBalance: number;
    deposits: DepositRow[];
    totalCount: number;
    hasOpenDeposit: boolean;
    allowConcurrentDeposits: boolean;
}

const OPEN_STATUSES = new Set(['pending', 'under_review']);

function formatCreatedAt(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleDateString(undefined, {
        dateStyle: 'medium',
    });
}

function formatCreditAmount(amount: string | number): string {
    return `+$${Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
}

export default function Deposits({
    walletBalance,
    deposits,
    totalCount,
    hasOpenDeposit,
    allowConcurrentDeposits,
}: DepositsProps) {
    const { flash } = usePage<SharedData>().props;
    const blockNewDeposit = hasOpenDeposit && !allowConcurrentDeposits;
    const waitingOnReview =
        hasOpenDeposit || deposits.some((deposit) => OPEN_STATUSES.has(deposit.status));

    useInertiaPoll(waitingOnReview, [
        'walletBalance',
        'deposits',
        'totalCount',
        'hasOpenDeposit',
        'allowConcurrentDeposits',
    ]);

    return (
        <PortalLayout breadcrumbs={[]} title="Deposits" description="Top up your wallet balance" page="deposits">
            <Head title="Deposits" />

            <div className="space-y-6">
                {flash.success && (
                    <Alert>
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}

                {flash.error && (
                    <Alert variant="destructive">
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                <Card className="border-primary/20 bg-primary/5 min-w-0 border shadow-sm">
                    <CardContent className="space-y-5 p-6">
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-sm">Wallet balance</p>
                            <p className="text-2xl font-bold">
                                ${walletBalance.toLocaleString(undefined, { minimumFractionDigits: 2 })}
                            </p>
                            {blockNewDeposit && (
                                <p className="text-muted-foreground mt-2 text-sm">
                                    You have a deposit awaiting review. Please wait for it to be processed before
                                    starting another.
                                </p>
                            )}
                            {hasOpenDeposit && allowConcurrentDeposits && (
                                <p className="text-muted-foreground mt-2 text-sm">
                                    You have a deposit awaiting review. You can still submit another deposit.
                                </p>
                            )}
                        </div>

                        <div className="grid grid-cols-3 gap-2 sm:gap-3">
                            {blockNewDeposit ? (
                                <Button type="button" size="sm" className="w-full" disabled>
                                    <Plus className="size-4" />
                                    Deposit
                                </Button>
                            ) : (
                                <Button asChild size="sm" className="w-full">
                                    <Link href="/deposits/new">
                                        <Plus className="size-4" />
                                        Deposit
                                    </Link>
                                </Button>
                            )}
                            <Button type="button" variant="outline" size="sm" className="w-full" disabled title="Coming soon">
                                <ArrowDownToLine className="size-4" />
                                Withdraw
                            </Button>
                            <Button type="button" variant="outline" size="sm" className="w-full" disabled title="Coming soon">
                                <ArrowLeftRight className="size-4" />
                                Transfer
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <Card className="min-w-0 overflow-hidden border shadow-sm">
                    <CardHeader className="bg-muted/30 flex flex-row items-center justify-between gap-3 space-y-0 border-b pb-4">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Wallet className="size-4 shrink-0" />
                            Recent deposits
                        </CardTitle>
                        {totalCount > 0 && (
                            <Button variant="outline" size="sm" asChild className="shrink-0">
                                <Link href="/deposits/history">View all deposits</Link>
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="p-0">
                        {deposits.length === 0 ? (
                            <p className="text-muted-foreground p-6 text-center text-sm">No deposits yet.</p>
                        ) : (
                            <ul className="divide-border divide-y">
                                {deposits.map((deposit) => (
                                    <li key={deposit.id}>
                                        <Link
                                            href={`/deposits/${deposit.id}`}
                                            className="hover:bg-muted/40 flex items-center gap-3 px-4 py-4 transition-colors sm:px-6"
                                        >
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-sm font-medium">{deposit.method_label}</p>
                                                <p className="text-muted-foreground text-xs">
                                                    {formatCreatedAt(deposit.created_at)}
                                                </p>
                                            </div>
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
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </PortalLayout>
    );
}
