import { CalloutCard } from '@/components/portal/callout-card';
import { CopyableValue } from '@/components/portal/copyable-value';
import { PortalIcon } from '@/components/portal/portal-icon';
import { ProofUploadField } from '@/components/portal/proof-upload-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type PaymentMethodOption, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Info } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Deposits', href: '/deposits' },
    { title: 'New deposit', href: '/deposits/new' },
    { title: 'Payment', href: '/deposits/payment' },
];

const ACCEPTED_MIME_TYPES = 'application/pdf,image/jpeg,image/png,image/webp,.pdf,.jpg,.jpeg,.png,.webp';

interface DepositsPaymentProps {
    amount: number;
    reference: string;
    paymentMethod: PaymentMethodOption;
}

export default function DepositsPayment({ amount, reference, paymentMethod }: DepositsPaymentProps) {
    const { errors } = usePage<SharedData>().props;
    const [proof, setProof] = useState<File | null>(null);
    const [processing, setProcessing] = useState(false);

    const amountDisplay = useMemo(
        () => `$${amount.toLocaleString(undefined, { minimumFractionDigits: 2 })}`,
        [amount],
    );

    const submitProof = (event: FormEvent) => {
        event.preventDefault();

        if (!proof) {
            return;
        }

        setProcessing(true);

        router.post(
            '/deposits',
            { proof },
            {
                forceFormData: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Make payment"
            description="Pay outside the app, then upload your proof"
            page="deposits"
        >
            <Head title="Make payment" />

            <div className="space-y-6">
                <Button variant="ghost" size="sm" asChild className="-ml-2 w-fit">
                    <Link href="/deposits/new">
                        <ArrowLeft className="size-4" />
                        Change method or amount
                    </Link>
                </Button>

                <Card className="min-w-0 border shadow-sm">
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div className="min-w-0 space-y-2">
                            <CardTitle className="flex items-center gap-2.5">
                                {paymentMethod.icon && <PortalIcon icon={paymentMethod.icon} size={28} />}
                                Payment method: {paymentMethod.label}
                            </CardTitle>
                            <CardDescription>Complete payment, then submit proof for review.</CardDescription>
                        </div>
                        <p className="bg-primary/10 text-primary shrink-0 rounded-md px-3 py-1.5 text-sm font-medium">
                            Amount: {amountDisplay}
                        </p>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        {paymentMethod.instructions && (
                            <CalloutCard icon={Info} title="Payment instructions">
                                <p>
                                    {paymentMethod.instructions} Send exactly <strong>{amountDisplay}</strong> and include
                                    your <strong>Reference ID</strong> in the payment memo when possible.
                                </p>
                            </CalloutCard>
                        )}

                        <div className="bg-muted/40 space-y-3 rounded-lg border p-4">
                            <p className="text-sm font-medium">Payment details</p>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <CopyableValue
                                    label="Reference ID"
                                    value={reference}
                                    className="rounded-md border border-transparent bg-background/60 px-2 py-1.5 sm:col-span-2"
                                />
                                {paymentMethod.pay_to?.map((row) => (
                                    <CopyableValue
                                        key={`${row.label}-${row.value}`}
                                        label={row.label}
                                        value={row.value}
                                        copyable={row.copyable !== false}
                                        className="rounded-md border border-transparent bg-background/60 px-2 py-1.5"
                                    />
                                ))}
                            </div>
                        </div>

                        <form onSubmit={submitProof} className="grid max-w-xl gap-4">
                            <ProofUploadField
                                accept={ACCEPTED_MIME_TYPES}
                                file={proof}
                                error={errors.proof}
                                onChange={setProof}
                                disabled={processing}
                            />

                            {errors.portal && <p className="text-destructive text-sm font-medium">{errors.portal}</p>}

                            <Button type="submit" disabled={processing || !proof}>
                                Submit deposit
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </PortalLayout>
    );
}
