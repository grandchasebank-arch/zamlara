import {
    PortalTable,
    PortalTableCard,
    PortalTableCell,
    PortalTableHead,
    PortalTableHeader,
    PortalTableRow,
    TableBody,
} from '@/components/portal/portal-table-card';
import { DepositMethodIcon } from '@/components/portal/deposit-method-icon';
import { StatusBadge } from '@/components/portal/status-badge';
import { Button } from '@/components/ui/button';
import { useInertiaPoll } from '@/hooks/use-inertia-poll';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type DepositRow } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Deposits', href: '/deposits' },
    { title: 'All deposits', href: '/deposits/history' },
];

interface DepositsHistoryProps {
    deposits: DepositRow[];
    walletBalance: number;
}

function formatCreatedAt(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/**
 * Column order mirrors GrandBank account history (transactions.blade.php) for deposits:
 * Amount → Type → Status → Reference ID → Method (Scope) → Created → Action (Receipt)
 */
export default function DepositsHistory({ deposits, walletBalance }: DepositsHistoryProps) {
    const waitingOnReview = deposits.some((deposit) => deposit.status === 'pending' || deposit.status === 'under_review');

    useInertiaPoll(waitingOnReview, ['deposits', 'walletBalance']);

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="All deposits"
            description={`Wallet balance $${walletBalance.toLocaleString(undefined, { minimumFractionDigits: 2 })}`}
            page="deposits"
        >
            <Head title="All deposits" />

            <div className="space-y-6">
                <Button variant="ghost" size="sm" asChild className="-ml-2 w-fit">
                    <Link href="/deposits">
                        <ArrowLeft className="size-4" />
                        Back to deposits
                    </Link>
                </Button>

                <PortalTableCard
                    title="Deposit history"
                    description="Open Receipt to view the full deposit confirmation."
                    isEmpty={deposits.length === 0}
                    emptyIllustration="deposits"
                    emptyTitle="No deposits yet"
                    emptyMessage="Add funds to your wallet when you're ready."
                    emptyAction={
                        <Button asChild size="sm">
                            <Link href="/deposits/new">Start a deposit</Link>
                        </Button>
                    }
                >
                    {deposits.length > 0 && (
                        <PortalTable>
                            <PortalTableHeader>
                                <PortalTableRow>
                                    <PortalTableHead>Amount</PortalTableHead>
                                    <PortalTableHead>Type</PortalTableHead>
                                    <PortalTableHead>Status</PortalTableHead>
                                    <PortalTableHead>Reference ID</PortalTableHead>
                                    <PortalTableHead>Method</PortalTableHead>
                                    <PortalTableHead>Created</PortalTableHead>
                                    <PortalTableHead className="text-right">Action</PortalTableHead>
                                </PortalTableRow>
                            </PortalTableHeader>
                            <TableBody>
                                {deposits.map((deposit) => (
                                    <PortalTableRow key={deposit.id}>
                                        <PortalTableCell className="font-medium whitespace-nowrap">
                                            $
                                            {Number(deposit.amount).toLocaleString(undefined, {
                                                minimumFractionDigits: 2,
                                            })}
                                        </PortalTableCell>
                                        <PortalTableCell>
                                            <span className="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800 dark:bg-green-950 dark:text-green-300">
                                                Credit
                                            </span>
                                        </PortalTableCell>
                                        <PortalTableCell className="max-w-[7rem] sm:max-w-none">
                                            <StatusBadge status={deposit.status} />
                                        </PortalTableCell>
                                        <PortalTableCell className="text-muted-foreground max-w-[10rem] font-mono text-xs sm:max-w-[16rem]">
                                            <span className="block truncate" title={deposit.reference ?? undefined}>
                                                {deposit.reference || 'N/A'}
                                            </span>
                                        </PortalTableCell>
                                        <PortalTableCell className="min-w-[10rem]">
                                            <DepositMethodIcon icon={deposit.method_icon} label={deposit.method_label} />
                                        </PortalTableCell>
                                        <PortalTableCell className="text-muted-foreground text-sm whitespace-nowrap">
                                            {formatCreatedAt(deposit.created_at)}
                                        </PortalTableCell>
                                        <PortalTableCell className="text-right">
                                            <Link
                                                href={`/deposits/${deposit.id}`}
                                                className="text-primary hover:bg-primary/5 inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium"
                                            >
                                                <FileText className="size-3.5" />
                                                Receipt
                                            </Link>
                                        </PortalTableCell>
                                    </PortalTableRow>
                                ))}
                            </TableBody>
                        </PortalTable>
                    )}
                </PortalTableCard>
            </div>
        </PortalLayout>
    );
}
