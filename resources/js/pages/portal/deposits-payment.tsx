import { CalloutCard } from '@/components/portal/callout-card';
import { CopyableValue } from '@/components/portal/copyable-value';
import { PortalIcon } from '@/components/portal/portal-icon';
import { PortalSubmitButton } from '@/components/portal/portal-submit-button';
import { ProofUploadField } from '@/components/portal/proof-upload-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type PaymentMethodOption, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Info } from 'lucide-react';
import { useMemo, useState, type FormEvent, type ReactNode } from 'react';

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

function PaymentStep({ step, title, description, children }: { step: number; title: string; description?: string; children: ReactNode }) {
    return (
        <div className="flex gap-3 sm:gap-4">
            <div
                className="bg-primary/10 text-primary flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold sm:size-7 sm:text-sm"
                aria-hidden
            >
                {step}
            </div>
            <div className="min-w-0 flex-1 space-y-3 pb-2">
                <div>
                    <h3 className="text-sm font-semibold">{title}</h3>
                    {description && <p className="text-muted-foreground mt-0.5 text-sm">{description}</p>}
                </div>
                {children}
            </div>
        </div>
    );
}

export default function DepositsPayment({ amount, reference: _reference, paymentMethod }: DepositsPaymentProps) {
    const { errors } = usePage<SharedData>().props;
    const [proof, setProof] = useState<File | null>(null);
    const [processing, setProcessing] = useState(false);
    const [uploadProgress, setUploadProgress] = useState<number | null>(null);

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
        setUploadProgress(0);

        router.post(
            '/deposits',
            { proof },
            {
                forceFormData: true,
                onProgress: (event) => {
                    setUploadProgress(event?.percentage ?? null);
                },
                onFinish: () => {
                    setProcessing(false);
                    setUploadProgress(null);
                },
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
                <Button variant="outline" size="sm" asChild className="w-fit">
                    <Link href="/deposits/new">
                        <ArrowLeft className="size-4" />
                        Change method or amount
                    </Link>
                </Button>

                <Card className="min-w-0 border py-0 shadow-sm">
                    <CardContent className="space-y-8 p-4 sm:p-8">
                        {/* Hero: the one number that matters */}
                        <div className="space-y-1 border-b pb-6 text-center">
                            <p className="text-4xl font-bold tabular-nums">{amountDisplay}</p>
                            <p className="text-muted-foreground flex items-center justify-center gap-1.5 text-sm">
                                {paymentMethod.icon && <PortalIcon icon={paymentMethod.icon} size={16} />}
                                via {paymentMethod.label}
                            </p>
                        </div>

                        <div className="space-y-6">
                            <PaymentStep
                                step={1}
                                title="Send your payment"
                                description={`Use the ${paymentMethod.label} details below to complete your transfer.`}
                            >
                                <div className="bg-muted/40 space-y-3 rounded-lg border p-4">
                                    {paymentMethod.pay_to?.map((row) => (
                                        <CopyableValue
                                            key={`${row.label}-${row.value}`}
                                            label={row.label}
                                            value={row.value}
                                            copyable={row.copyable !== false}
                                            className="bg-background/60 rounded-md border border-transparent px-2 py-1.5"
                                        />
                                    ))}
                                </div>
                                {paymentMethod.instructions && (
                                    <CalloutCard icon={Info} title="Payment instructions">
                                        <p>{paymentMethod.instructions}</p>
                                    </CalloutCard>
                                )}
                            </PaymentStep>

                            <PaymentStep
                                step={2}
                                title="Upload your proof of payment"
                                description="A screenshot or PDF of the completed transfer."
                            >
                                <form onSubmit={submitProof} className="grid max-w-xl gap-4">
                                    <ProofUploadField
                                        accept={ACCEPTED_MIME_TYPES}
                                        file={proof}
                                        error={errors.proof}
                                        onChange={setProof}
                                        disabled={processing}
                                        uploadProgress={uploadProgress}
                                    />

                                    {errors.portal && <p className="text-destructive text-sm font-medium">{errors.portal}</p>}

                                    <PortalSubmitButton
                                        processing={processing}
                                        disabled={!proof}
                                        idleLabel="Submit deposit for review"
                                        processingLabel="Submitting…"
                                    />
                                    <p className="text-muted-foreground text-xs">
                                        Your deposit is reviewed by our team. Funds appear in your balance once the payment is
                                        confirmed.
                                    </p>
                                </form>
                            </PaymentStep>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </PortalLayout>
    );
}
