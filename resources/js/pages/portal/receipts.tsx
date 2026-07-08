import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { CalloutCard } from '@/components/portal/callout-card';
import {
    PortalTable,
    PortalTableCard,
    PortalTableCell,
    PortalTableHead,
    PortalTableHeader,
    PortalTableRow,
    TableBody,
} from '@/components/portal/portal-table-card';
import { StatusBadge } from '@/components/portal/status-badge';
import InputError from '@/components/input-error';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type ReceiptRow, type SharedData, type UploadableRequest } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Receipts', href: '/receipts' }];

interface ReceiptsProps {
    receipts: ReceiptRow[];
    uploadableRequests: UploadableRequest[];
    receiptUploadEnabled: boolean;
    paymentInstructionsEnabled: boolean;
    splitPaymentEnabled: boolean;
}

export default function Receipts({
    receipts,
    uploadableRequests,
    receiptUploadEnabled,
    paymentInstructionsEnabled,
    splitPaymentEnabled,
}: ReceiptsProps) {
    const { flash } = usePage<SharedData>().props;

    const { data, setData, post, processing, errors, reset } = useForm<{
        upgrade_request_id: string;
        file: File | null;
        amount_claimed: string;
        member_note: string;
    }>({
        upgrade_request_id: '',
        file: null,
        amount_claimed: '',
        member_note: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/receipts', {
            forceFormData: true,
            onSuccess: () => {
                reset();
            },
        });
    };

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Receipts"
            description="Upload payment proof for your upgrade requests"
            maxWidth="4xl"
        >
            <Head title="Receipts" />

            {flash.success && (
                <Alert>
                    <AlertDescription>{flash.success}</AlertDescription>
                </Alert>
            )}

            {paymentInstructionsEnabled && (
                <Card className="border shadow-sm">
                    <CardHeader>
                        <CardTitle>Payment instructions</CardTitle>
                        <CardDescription>Follow these steps before uploading your receipt.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm text-muted-foreground">
                        <p>1. Complete your transfer using the payment details provided for your upgrade tier.</p>
                        <p>2. Save your bank or payment confirmation as a PDF or clear screenshot.</p>
                        <p>3. Upload the receipt below and enter the exact amount you paid.</p>
                    </CardContent>
                </Card>
            )}

            {splitPaymentEnabled && (
                <CalloutCard icon={Info} title="Split payments enabled">
                    You can submit multiple receipts toward the same upgrade request until the full amount is paid.
                </CalloutCard>
            )}

            <Card className="border shadow-sm">
                <CardHeader>
                    <CardTitle>Upload receipt</CardTitle>
                    <CardDescription>Attach payment proof to an eligible upgrade request.</CardDescription>
                </CardHeader>
                <CardContent>
                    {!receiptUploadEnabled ? (
                        <p className="text-sm text-muted-foreground">Receipt upload is not enabled for your account.</p>
                    ) : uploadableRequests.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No upgrade requests are open for receipt upload.</p>
                    ) : (
                        <form onSubmit={submit} className="grid max-w-xl gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="upgrade_request_id">Upgrade request</Label>
                                <Select value={data.upgrade_request_id} onValueChange={(value) => setData('upgrade_request_id', value)}>
                                    <SelectTrigger id="upgrade_request_id">
                                        <SelectValue placeholder="Select request" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {uploadableRequests.map((request) => (
                                            <SelectItem key={request.id} value={request.id}>
                                                {request.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.upgrade_request_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="file">Receipt file</Label>
                                <Input
                                    id="file"
                                    type="file"
                                    accept=".pdf,image/*"
                                    onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                                />
                                <InputError message={errors.file} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="amount_claimed">Amount claimed</Label>
                                <Input
                                    id="amount_claimed"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.amount_claimed}
                                    onChange={(e) => setData('amount_claimed', e.target.value)}
                                />
                                <InputError message={errors.amount_claimed} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="member_note">Note (optional)</Label>
                                <Input
                                    id="member_note"
                                    value={data.member_note}
                                    onChange={(e) => setData('member_note', e.target.value)}
                                />
                                <InputError message={errors.member_note} />
                            </div>
                            <InputError message={errors.portal} />
                            <Button type="submit" disabled={processing || !data.file || !data.upgrade_request_id}>
                                Upload receipt
                            </Button>
                        </form>
                    )}
                </CardContent>
            </Card>

            <PortalTableCard
                title="Submitted receipts"
                description="Your payment receipt history."
                isEmpty={receipts.length === 0}
                emptyMessage="No receipts uploaded yet."
            >
                <PortalTable>
                    <PortalTableHeader>
                        <PortalTableRow>
                            <PortalTableHead>Upgrade</PortalTableHead>
                            <PortalTableHead>Amount</PortalTableHead>
                            <PortalTableHead>Status</PortalTableHead>
                            <PortalTableHead>Submitted</PortalTableHead>
                        </PortalTableRow>
                    </PortalTableHeader>
                    <TableBody>
                        {receipts.map((receipt) => (
                            <PortalTableRow key={receipt.id}>
                                <PortalTableCell>{receipt.upgrade_to_tier ?? '—'}</PortalTableCell>
                                <PortalTableCell>${Number(receipt.amount_claimed).toLocaleString()}</PortalTableCell>
                                <PortalTableCell>
                                    <StatusBadge status={receipt.status} />
                                </PortalTableCell>
                                <PortalTableCell>
                                    {receipt.submitted_at ? new Date(receipt.submitted_at).toLocaleDateString() : '—'}
                                </PortalTableCell>
                            </PortalTableRow>
                        ))}
                    </TableBody>
                </PortalTable>
            </PortalTableCard>
        </PortalLayout>
    );
}
