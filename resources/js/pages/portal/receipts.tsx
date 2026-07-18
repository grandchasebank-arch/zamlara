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
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type ReceiptRow, type SharedData, type UploadableRequest } from '@/types';
import { zodResolver } from '@hookform/resolvers/zod';
import { Head, router, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Receipts', href: '/receipts' }];

const ACCEPTED_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'] as const;
const MAX_FILE_BYTES = 10 * 1024 * 1024;

const receiptFormSchema = z.object({
    upgrade_request_id: z.string().uuid('Select an upgrade request'),
    file: z
        .file({ error: 'Receipt file is required' })
        .max(MAX_FILE_BYTES, 'File must be 10MB or smaller')
        .mime([...ACCEPTED_MIME_TYPES], 'File must be a PDF or image (jpeg, png, webp)'),
    amount_claimed: z
        .string()
        .min(1, 'Amount is required')
        .refine((value) => Number(value) > 0, 'Amount must be greater than 0'),
    member_note: z.string().max(2000, 'Note must be 2000 characters or fewer').optional(),
});

type ReceiptFormValues = z.infer<typeof receiptFormSchema>;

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
    const [processing, setProcessing] = useState(false);

    const form = useForm<ReceiptFormValues>({
        resolver: zodResolver(receiptFormSchema),
        defaultValues: {
            upgrade_request_id: '',
            amount_claimed: '',
            member_note: '',
        },
    });

    const onSubmit = form.handleSubmit((values) => {
        setProcessing(true);
        router.post(
            '/receipts',
            {
                upgrade_request_id: values.upgrade_request_id,
                file: values.file,
                amount_claimed: values.amount_claimed,
                member_note: values.member_note ?? '',
            },
            {
                forceFormData: true,
                onSuccess: () => {
                    form.reset({
                        upgrade_request_id: '',
                        amount_claimed: '',
                        member_note: '',
                    });
                },
                onError: (errors) => {
                    Object.entries(errors).forEach(([key, message]) => {
                        if (key === 'portal') {
                            form.setError('root', { message: String(message) });
                            return;
                        }
                        form.setError(key as keyof ReceiptFormValues, { message: String(message) });
                    });
                },
                onFinish: () => setProcessing(false),
            },
        );
    });

    return (
        <PortalLayout breadcrumbs={breadcrumbs} title="Receipts" description="Upload payment proof for your upgrade requests" page="receipts">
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
                    <CardContent className="text-muted-foreground space-y-2 text-sm">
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
                        <p className="text-muted-foreground text-sm">Receipt upload is not enabled for your account.</p>
                    ) : uploadableRequests.length === 0 ? (
                        <p className="text-muted-foreground text-sm">No upgrade requests are open for receipt upload.</p>
                    ) : (
                        <Form {...form}>
                            <form onSubmit={onSubmit} className="grid max-w-xl gap-4">
                                <FormField
                                    control={form.control}
                                    name="upgrade_request_id"
                                    render={({ field }) => (
                                        <FormItem>
                                            <FormLabel>Upgrade request</FormLabel>
                                            <Select onValueChange={field.onChange} value={field.value}>
                                                <FormControl>
                                                    <SelectTrigger>
                                                        <SelectValue placeholder="Select request" />
                                                    </SelectTrigger>
                                                </FormControl>
                                                <SelectContent>
                                                    {uploadableRequests.map((request) => (
                                                        <SelectItem key={request.id} value={request.id}>
                                                            {request.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <FormMessage />
                                        </FormItem>
                                    )}
                                />

                                <FormField
                                    control={form.control}
                                    name="file"
                                    render={({ field: { onChange, value: _value, ...field } }) => (
                                        <FormItem>
                                            <FormLabel>Receipt file</FormLabel>
                                            <FormControl>
                                                <Input
                                                    type="file"
                                                    accept=".pdf,image/jpeg,image/png,image/webp"
                                                    onChange={(event) => onChange(event.target.files?.[0])}
                                                    {...field}
                                                />
                                            </FormControl>
                                            <FormMessage />
                                        </FormItem>
                                    )}
                                />

                                <FormField
                                    control={form.control}
                                    name="amount_claimed"
                                    render={({ field }) => (
                                        <FormItem>
                                            <FormLabel>Amount claimed</FormLabel>
                                            <FormControl>
                                                <Input type="number" min="0" step="0.01" {...field} />
                                            </FormControl>
                                            <FormMessage />
                                        </FormItem>
                                    )}
                                />

                                <FormField
                                    control={form.control}
                                    name="member_note"
                                    render={({ field }) => (
                                        <FormItem>
                                            <FormLabel>Note (optional)</FormLabel>
                                            <FormControl>
                                                <Input {...field} />
                                            </FormControl>
                                            <FormMessage />
                                        </FormItem>
                                    )}
                                />

                                {form.formState.errors.root && (
                                    <p className="text-destructive text-sm font-medium">{form.formState.errors.root.message}</p>
                                )}

                                <Button type="submit" disabled={processing}>
                                    Upload receipt
                                </Button>
                            </form>
                        </Form>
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
                                <PortalTableCell>{receipt.submitted_at ? new Date(receipt.submitted_at).toLocaleDateString() : '—'}</PortalTableCell>
                            </PortalTableRow>
                        ))}
                    </TableBody>
                </PortalTable>
            </PortalTableCard>
        </PortalLayout>
    );
}
