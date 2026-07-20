import { SiteBrandMark } from '@/components/site-brand-mark';
import { CopyableValue } from '@/components/portal/copyable-value';
import { PaymentTimeline } from '@/components/portal/payment-timeline';
import { PortalIcon } from '@/components/portal/portal-icon';
import { StatusBadge } from '@/components/portal/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useInertiaPoll } from '@/hooks/use-inertia-poll';
import PortalLayout from '@/layouts/portal/portal-layout';
import { downloadElementAsPng } from '@/lib/download-element';
import { type BreadcrumbItem, type DepositRow, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Download, FileImage, Loader2 } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';

interface DepositsReceiptProps {
    deposit: DepositRow;
}

const PENDING_STATUSES = ['pending', 'under_review'];

export default function DepositsReceipt({ deposit }: DepositsReceiptProps) {
    const { flash, member, siteBranding } = usePage<SharedData>().props;
    const fromName = siteBranding?.company_name ?? siteBranding?.site_name ?? '—';
    const receiptRef = useRef<HTMLDivElement>(null);
    const [exporting, setExporting] = useState(false);

    const isPending = PENDING_STATUSES.includes(deposit.status);

    useInertiaPoll(isPending, ['deposit']);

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

    const receiptNumber = deposit.reference ?? deposit.id.slice(0, 8).toUpperCase();
    const exportBase = `deposit-receipt-${receiptNumber.replace(/[^a-zA-Z0-9-_]/g, '-')}`;

    const saveImage = async () => {
        const node = receiptRef.current;

        if (!node || exporting) {
            return;
        }

        setExporting(true);

        try {
            await downloadElementAsPng(node, exportBase);
        } catch (error) {
            console.error('Receipt export failed', error);
        } finally {
            setExporting(false);
        }
    };

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Deposit receipt"
            description="Proof of your funding request"
            page="deposits"
        >
            <Head title="Deposit receipt" />

            <div className="space-y-6 pb-24">
                {flash.error && (
                    <Alert variant="destructive">
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                <div className="flex flex-wrap gap-2">
                    <Button variant="ghost" size="sm" asChild className="-ml-2">
                        <Link href="/deposits/history">
                            <ArrowLeft className="size-4" />
                            All deposits
                        </Link>
                    </Button>
                </div>

                <Card className="min-w-0 gap-0 overflow-hidden border py-0 shadow-sm">
                    <div className="bg-primary h-1.5 w-full" aria-hidden />
                    <CardContent className="space-y-8 p-6 sm:p-8">
                        <div>
                            <p className="text-muted-foreground mb-4 text-xs font-medium tracking-wide uppercase">
                                Payment status
                            </p>
                            <PaymentTimeline status={deposit.status} submittedAt={deposit.created_at} />
                        </div>

                        {/* Captured region for PDF / image export */}
                        <div
                            ref={receiptRef}
                            className="bg-card space-y-8 rounded-lg border p-5 sm:p-6"
                        >
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="flex min-w-0 items-center gap-3">
                                    <SiteBrandMark
                                        showName
                                        logoClassName="size-9"
                                        nameClassName="truncate text-lg font-semibold"
                                    />
                                </div>
                                <div className="space-y-1 sm:text-right">
                                    <p className="text-muted-foreground text-xs font-semibold tracking-widest uppercase">
                                        Deposit receipt
                                    </p>
                                    <p className="font-mono text-sm font-medium break-all">{receiptNumber}</p>
                                    <StatusBadge status={deposit.status} />
                                </div>
                            </div>

                            <div className="grid gap-6 sm:grid-cols-3">
                                <div className="min-w-0 space-y-1">
                                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                                        From
                                    </p>
                                    <p className="text-sm font-medium">{fromName}</p>
                                </div>
                                <div className="min-w-0 space-y-1">
                                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                                        Billed to
                                    </p>
                                    <p className="truncate text-sm font-medium">{member?.name ?? '—'}</p>
                                    {member?.email && (
                                        <p className="text-muted-foreground truncate text-sm">{member.email}</p>
                                    )}
                                </div>
                                <div className="min-w-0 space-y-1 sm:text-right">
                                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                                        Submitted
                                    </p>
                                    <p className="text-sm font-medium">{submittedDisplay}</p>
                                </div>
                            </div>

                            <div>
                                <div className="text-muted-foreground grid grid-cols-[1fr_auto] gap-4 border-b pb-2 text-xs font-medium tracking-wide uppercase">
                                    <p>Description</p>
                                    <p className="text-right">Amount</p>
                                </div>
                                <div className="grid grid-cols-[1fr_auto] gap-4 border-b py-3">
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium">Account deposit</p>
                                        <p className="text-muted-foreground flex items-center gap-1.5 text-sm">
                                            <PortalIcon icon={deposit.method_icon} size={16} />
                                            via {deposit.method_label}
                                        </p>
                                    </div>
                                    <p className="text-right text-sm font-medium tabular-nums">{amountDisplay}</p>
                                </div>

                                <div className="ml-auto mt-4 flex max-w-xs items-baseline justify-between gap-6 sm:max-w-sm">
                                    <p className="text-sm font-medium">Total</p>
                                    <p className="text-3xl font-bold tabular-nums">{amountDisplay}</p>
                                </div>
                            </div>

                            {deposit.reference && (
                                <div className="bg-muted/40 rounded-lg border p-3">
                                    <CopyableValue label="Payment reference" value={deposit.reference} />
                                </div>
                            )}

                            <p className="text-muted-foreground border-t pt-4 text-xs leading-relaxed">
                                This receipt confirms a funding request submitted to {fromName}. Funds are credited
                                to your account balance once the payment is confirmed. Keep the receipt number{' '}
                                <span className="font-mono">{receiptNumber}</span> for any support enquiry.
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div className="bg-background/95 border-border fixed inset-x-0 bottom-0 z-40 border-t backdrop-blur supports-[backdrop-filter]:bg-background/80">
                <div className="mx-auto flex w-full max-w-4xl gap-2 px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] md:px-6">
                    <Button
                        variant="outline"
                        className="min-w-0 flex-1"
                        type="button"
                        disabled={exporting}
                        onClick={() => void saveImage()}
                    >
                        {exporting ? <Loader2 className="size-4 animate-spin" /> : <FileImage className="size-4" />}
                        Save image
                    </Button>
                    <Button variant="default" className="min-w-0 flex-1" asChild>
                        <a href={`/deposits/${deposit.id}/receipt`} download>
                            <Download className="size-4" />
                            Download PDF
                        </a>
                    </Button>
                </div>
            </div>
        </PortalLayout>
    );
}
