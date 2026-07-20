import { FormField } from '@/components/portal/form-field';
import { PortalIcon } from '@/components/portal/portal-icon';
import { PortalSubmitButton } from '@/components/portal/portal-submit-button';
import { SelectableCard } from '@/components/portal/selectable-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import PortalLayout from '@/layouts/portal/portal-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type PaymentMethodOption, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState, type FormEvent } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Deposits', href: '/deposits' },
    { title: 'New deposit', href: '/deposits/new' },
];

interface DepositsNewProps {
    paymentMethods: PaymentMethodOption[];
    quickAmounts: number[];
    prefillAmount?: string | null;
    walletBalance: number;
}

export default function DepositsNew({
    paymentMethods,
    quickAmounts,
    prefillAmount,
    walletBalance,
}: DepositsNewProps) {
    const { errors } = usePage<SharedData>().props;
    const [method, setMethod] = useState('');
    const [amount, setAmount] = useState(prefillAmount ?? '');
    const [processing, setProcessing] = useState(false);

    const selectedAmount = Number(amount);

    const continueToPayment = (event: FormEvent) => {
        event.preventDefault();
        setProcessing(true);

        router.post(
            '/deposits/start',
            { method, amount },
            {
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="New deposit"
            description="Choose a payment method and amount"
            page="deposits"
        >
            <Head title="New deposit" />

            <div className="space-y-6">
                <Button variant="ghost" size="sm" asChild className="-ml-2 w-fit">
                    <Link href="/deposits">
                        <ArrowLeft className="size-4" />
                        Back to deposits
                    </Link>
                </Button>

                <Card className="border shadow-sm">
                    <CardHeader>
                        <CardTitle>Start a deposit</CardTitle>
                        <CardDescription>
                            Current wallet balance: $
                            {walletBalance.toLocaleString(undefined, { minimumFractionDigits: 2 })}. You will see payment
                            instructions on the next step.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={continueToPayment} className="grid max-w-xl gap-6">
                            <div className="grid gap-3">
                                <p className="text-sm font-medium">Payment method</p>
                                {paymentMethods.map((item) => (
                                    <SelectableCard
                                        key={item.value}
                                        selected={method === item.value}
                                        onSelect={() => setMethod(item.value)}
                                        title={item.label}
                                        description={item.description}
                                        icon={item.icon ? <PortalIcon icon={item.icon} size={28} /> : undefined}
                                    />
                                ))}
                                {errors.method && <p className="text-destructive text-sm font-medium">{errors.method}</p>}
                            </div>

                            <div className="grid gap-3">
                                <FormField label="Amount (USD)" htmlFor="amount" error={errors.amount}>
                                    <Input
                                        id="amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                        value={amount}
                                        onChange={(event) => setAmount(event.target.value)}
                                        required
                                    />
                                </FormField>

                                {quickAmounts.length > 0 && (
                                    <div className="flex flex-wrap gap-2">
                                        {quickAmounts.map((quickAmount) => {
                                            const isSelected = selectedAmount === quickAmount;

                                            return (
                                                <Button
                                                    key={quickAmount}
                                                    type="button"
                                                    size="sm"
                                                    variant={isSelected ? 'default' : 'outline'}
                                                    className={cn(!isSelected && 'bg-background')}
                                                    onClick={() => setAmount(String(quickAmount))}
                                                >
                                                    ${quickAmount.toLocaleString()}
                                                </Button>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>

                            {errors.portal && <p className="text-destructive text-sm font-medium">{errors.portal}</p>}

                            <PortalSubmitButton
                                processing={processing}
                                disabled={!method || !amount}
                                idleLabel="Continue to payment"
                                processingLabel="Preparing payment…"
                            />
                        </form>
                    </CardContent>
                </Card>
            </div>
        </PortalLayout>
    );
}
