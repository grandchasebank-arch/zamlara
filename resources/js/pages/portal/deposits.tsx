import { DepositList } from '@/components/portal/deposit-list-row';
import { PortalEmptyState } from '@/components/portal/portal-empty-state';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useInertiaPoll } from '@/hooks/use-inertia-poll';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type DepositRow, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { Plus, Wallet } from 'lucide-react';

interface DepositsProps {
    walletBalance: number;
    deposits: DepositRow[];
    totalCount: number;
    hasOpenDeposit: boolean;
    allowConcurrentDeposits: boolean;
}

const OPEN_STATUSES = new Set(['pending', 'under_review']);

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
        <PortalLayout breadcrumbs={[]} title="Deposits" description="Add funds to your wallet" page="deposits">
            <Head title="Deposits" />

            <div className="space-y-6">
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

                        {blockNewDeposit ? (
                            <Button type="button" size="sm" className="w-full sm:w-auto" disabled>
                                <Plus className="size-4" />
                                Deposit
                            </Button>
                        ) : (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <Link href="/deposits/new">
                                    <Plus className="size-4" />
                                    Deposit
                                </Link>
                            </Button>
                        )}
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
                            <PortalEmptyState
                                illustration="deposits"
                                title="No deposits yet"
                                message="Add funds to your wallet when you're ready."
                                action={
                                    !blockNewDeposit ? (
                                        <Button asChild size="sm">
                                            <Link href="/deposits/new">Start a deposit</Link>
                                        </Button>
                                    ) : undefined
                                }
                            />
                        ) : (
                            <DepositList deposits={deposits} />
                        )}
                    </CardContent>
                </Card>
            </div>
        </PortalLayout>
    );
}
