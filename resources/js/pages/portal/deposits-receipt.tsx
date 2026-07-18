import { CopyableValue } from '@/components/portal/copyable-value';
import { PortalIcon } from '@/components/portal/portal-icon';
import { StatusBadge } from '@/components/portal/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useInertiaPoll } from '@/hooks/use-inertia-poll';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type DepositRow, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { useMemo } from 'react';

interface DepositsReceiptProps {
    deposit: DepositRow;
}

export default function DepositsReceipt({ deposit }: DepositsReceiptProps) {
    const { flash } = usePage<SharedData>().props;

    useInertiaPoll(['pending', 'under_review'].includes(deposit.status), ['deposit']);

    const breadcrumbs: BreadcrumbItem[] = useMemo(
        () => [
            { title: 'Deposits', href: '/deposits' },
            { title: 'All deposits', href: '/deposits/history' },
            { title: 'Receipt', href: `/deposits/${deposit.id}` },
        ],
        [deposit.id],
    );

    const amountDisplay = useMemo(
        () => `$${Number(deposit.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}`,
        [deposit.amount],
    );

    const submittedDisplay = deposit.created_at
        ? new Date(deposit.created_at).toLocaleString(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Deposit receipt"
            description="Proof of your funding request"
            page="deposits"
        >
            <Head title="Deposit receipt" />

            <div className="space-y-6">
                {flash.success && (
                    <Alert>
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}

                <div className="flex flex-wrap gap-2">
                    <Button variant="ghost" size="sm" asChild className="-ml-2">
                        <Link href="/deposits/history">
                            <ArrowLeft className="size-4" />
                            All deposits
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" type="button" className="print:hidden" onClick={() => window.print()}>
                        <Printer className="size-4" />
                        Print
                    </Button>
                </div>

                <Card className="min-w-0 overflow-hidden border shadow-sm">
                    <CardHeader className="bg-primary text-primary-foreground space-y-3">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div className="min-w-0 space-y-1">
                                <CardTitle className="text-xl">Deposit receipt</CardTitle>
                                <CardDescription className="text-primary-foreground/80">
                                    Keep this reference for your records.
                                </CardDescription>
                            </div>
                            <StatusBadge status={deposit.status} className="bg-background/15 text-primary-foreground self-start" />
                        </div>
                        {deposit.reference && (
                            <p className="font-mono text-sm break-all">Ref: {deposit.reference}</p>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-6 pt-6">
                        <p className="text-muted-foreground text-sm">
                            Deposit of <strong className="text-foreground">{amountDisplay}</strong> via{' '}
                            <strong className="text-foreground">{deposit.method_label}</strong>.
                        </p>

                        <div className="bg-muted/40 grid gap-3 rounded-lg border p-4 sm:grid-cols-2">
                            {deposit.reference && (
                                <CopyableValue
                                    label="Reference ID"
                                    value={deposit.reference}
                                    className="sm:col-span-2"
                                />
                            )}
                            <div>
                                <p className="text-muted-foreground text-xs">Amount</p>
                                <p className="text-sm font-medium">{amountDisplay}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Method</p>
                                <p className="flex items-center gap-2 text-sm font-medium">
                                    <PortalIcon icon="lucide:wallet" size={16} className="text-muted-foreground" />
                                    {deposit.method_label}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Status</p>
                                <div className="mt-1">
                                    <StatusBadge status={deposit.status} />
                                </div>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Submitted</p>
                                <p className="text-sm font-medium">{submittedDisplay}</p>
                            </div>
                        </div>

                        <div className="flex flex-wrap gap-2 print:hidden">
                            <Button asChild>
                                <Link href="/deposits">Back to deposits</Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href="/deposits/history">View all</Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </PortalLayout>
    );
}
