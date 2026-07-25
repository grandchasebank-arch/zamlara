import { CalloutCard } from '@/components/portal/callout-card';
import { PageHero } from '@/components/portal/page-hero';
import {
    PortalTable,
    PortalTableCard,
    PortalTableCell,
    PortalTableHead,
    PortalTableHeader,
    PortalTableRow,
    TableBody,
} from '@/components/portal/portal-table-card';
import { PortalSubmitButton } from '@/components/portal/portal-submit-button';
import { SelectableCard } from '@/components/portal/selectable-card';
import { StatusBadge } from '@/components/portal/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Form, FormField, FormItem, FormMessage } from '@/components/ui/form';
import PortalLayout from '@/layouts/portal/portal-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData, type UpgradeRequestRow } from '@/types';
import { zodResolver } from '@hookform/resolvers/zod';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowUpRight, Info, LoaderCircle, Sparkles, Wallet } from 'lucide-react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Upgrades', href: '/upgrades' }];

const upgradeFormSchema = z.object({
    to_tier: z.string().min(1, 'Select a tier to upgrade to'),
});

type UpgradeFormValues = z.infer<typeof upgradeFormSchema>;

interface TierOption {
    name: string;
    label: string;
    price: string;
    priceValue?: number;
    rank: number;
}

interface UpgradesProps {
    upgradeRequests: (UpgradeRequestRow & { can_cancel: boolean })[];
    availableTiers: TierOption[];
    upgradeEnabled: boolean;
    walletBalance: number;
}

function formatMoney(value: number): string {
    return `$${value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

export default function Upgrades({ upgradeRequests, availableTiers, upgradeEnabled, walletBalance }: UpgradesProps) {
    const { member, flash } = usePage<SharedData>().props;
    const [processing, setProcessing] = useState(false);
    const [cancellingId, setCancellingId] = useState<string | null>(null);

    const form = useForm<UpgradeFormValues>({
        resolver: zodResolver(upgradeFormSchema),
        defaultValues: {
            to_tier: '',
        },
    });

    const selectedTier = form.watch('to_tier');
    const selectedTierMeta = availableTiers.find((tier) => tier.name === selectedTier);

    const onSubmit = form.handleSubmit((values) => {
        setProcessing(true);
        router.post('/upgrades', values, {
            onSuccess: () => {
                form.reset({ to_tier: '' });
            },
            onError: (errors) => {
                Object.entries(errors).forEach(([key, message]) => {
                    if (key === 'portal') {
                        form.setError('root', { message: String(message) });
                        return;
                    }
                    form.setError(key as keyof UpgradeFormValues, { message: String(message) });
                });
            },
            onFinish: () => setProcessing(false),
        });
    });

    const cancelRequest = (id: string) => {
        setCancellingId(id);
        router.delete(`/upgrades/${id}`, {
            onFinish: () => setCancellingId(null),
        });
    };

    const heroDescription = member ? `Current tier: ${member.tier}` : undefined;

    return (
        <PortalLayout breadcrumbs={breadcrumbs} title="Upgrades" description="Request a membership tier upgrade" page="upgrades">
            <Head title="Upgrades" />

            {flash.error && (
                <Alert variant="destructive">
                    <AlertDescription>{flash.error}</AlertDescription>
                </Alert>
            )}

            <Card className="border-primary/20 bg-primary/5 border shadow-sm">
                <CardContent className="flex items-center justify-between gap-4 p-6">
                    <div>
                        <p className="text-muted-foreground text-sm">Wallet balance</p>
                        <p className="text-2xl font-bold">{formatMoney(walletBalance)}</p>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <Link href="/deposits">
                            <Wallet className="size-4" />
                            Top up wallet
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <Card className="overflow-hidden border shadow-md">
                <PageHero icon={ArrowUpRight} title="Request upgrade" description={heroDescription} />
                <CardContent className="space-y-6 p-6 md:p-8">
                    {!upgradeEnabled ? (
                        <p className="text-muted-foreground text-sm">Upgrades are temporarily disabled.</p>
                    ) : availableTiers.length === 0 ? (
                        <p className="text-muted-foreground text-sm">You are already at the highest available tier.</p>
                    ) : (
                        <Form {...form}>
                            <form onSubmit={onSubmit} className="space-y-6">
                                <FormField
                                    control={form.control}
                                    name="to_tier"
                                    render={({ field }) => (
                                        <FormItem>
                                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                {availableTiers.map((tier) => (
                                                    <SelectableCard
                                                        key={tier.name}
                                                        selected={field.value === tier.name}
                                                        onSelect={() => field.onChange(tier.name)}
                                                        title={tier.label}
                                                        description={tier.price}
                                                        icon={
                                                            <div className="bg-primary/10 flex size-10 items-center justify-center rounded-full">
                                                                <Sparkles className="text-primary size-5" />
                                                            </div>
                                                        }
                                                    />
                                                ))}
                                            </div>
                                            <FormMessage />
                                        </FormItem>
                                    )}
                                />

                                {selectedTierMeta && (
                                    <CalloutCard icon={Info} title="Funding at submit">
                                        {formatMoney(walletBalance)} of {selectedTierMeta.price} covered
                                        {walletBalance < (selectedTierMeta.priceValue ?? 0)
                                            ? ` — ${formatMoney((selectedTierMeta.priceValue ?? 0) - walletBalance)} still needed`
                                            : ' — fully covered'}
                                    </CalloutCard>
                                )}

                                {form.formState.errors.root && (
                                    <p className="text-destructive text-sm font-medium">{form.formState.errors.root.message}</p>
                                )}

                                <PortalSubmitButton
                                    processing={processing}
                                    disabled={!selectedTier}
                                    idleLabel="Submit request"
                                    processingLabel="Submitting…"
                                    className={cn('w-full sm:w-auto', !selectedTier && 'opacity-60')}
                                />
                            </form>
                        </Form>
                    )}
                    <CalloutCard icon={Info} title="Underfunded requests are allowed">
                        You can submit an upgrade before your wallet fully covers the tier price. Top up on the Deposits page any time.
                    </CalloutCard>
                </CardContent>
            </Card>

            <PortalTableCard
                title="Your requests"
                description="Track funding progress and cancel in-flight requests."
                isEmpty={upgradeRequests.length === 0}
                emptyIllustration="upgrades"
                emptyTitle="No upgrade requests yet"
                emptyMessage="Choose a tier above to get started."
            >
                {upgradeRequests.length > 0 && (
                    <>
                        <div className="hidden md:block">
                            <PortalTable>
                                <PortalTableHeader>
                                    <PortalTableRow>
                                        <PortalTableHead>From</PortalTableHead>
                                        <PortalTableHead>To</PortalTableHead>
                                        <PortalTableHead>Funding</PortalTableHead>
                                        <PortalTableHead>Status</PortalTableHead>
                                        <PortalTableHead className="text-right">Actions</PortalTableHead>
                                    </PortalTableRow>
                                </PortalTableHeader>
                                <TableBody>
                                    {upgradeRequests.map((request) => (
                                        <PortalTableRow key={request.id}>
                                            <PortalTableCell>{request.from_tier}</PortalTableCell>
                                            <PortalTableCell>{request.to_tier}</PortalTableCell>
                                            <PortalTableCell>
                                                <div className="space-y-1">
                                                    <p className="text-sm">
                                                        {formatMoney(Number(request.funded_amount))} of {formatMoney(Number(request.tier_price))}{' '}
                                                        covered
                                                    </p>
                                                    {Number(request.shortfall) > 0 && (
                                                        <p className="text-muted-foreground text-xs">
                                                            {formatMoney(Number(request.shortfall))} still needed
                                                        </p>
                                                    )}
                                                </div>
                                            </PortalTableCell>
                                            <PortalTableCell>
                                                <StatusBadge status={request.status} />
                                            </PortalTableCell>
                                            <PortalTableCell className="text-right">
                                                <div className="flex justify-end gap-2">
                                                    {Number(request.shortfall) > 0 && (
                                                        <Button asChild variant="secondary" size="sm">
                                                            <Link href={`/deposits/new?amount=${request.shortfall}`}>Top up now</Link>
                                                        </Button>
                                                    )}
                                                    {request.can_cancel && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            disabled={cancellingId === request.id}
                                                            onClick={() => cancelRequest(request.id)}
                                                        >
                                                            {cancellingId === request.id ? (
                                                                <>
                                                                    <LoaderCircle className="size-4 animate-spin" />
                                                                    Cancelling…
                                                                </>
                                                            ) : (
                                                                'Cancel'
                                                            )}
                                                        </Button>
                                                    )}
                                                </div>
                                            </PortalTableCell>
                                        </PortalTableRow>
                                    ))}
                                </TableBody>
                            </PortalTable>
                        </div>
                        <div className="space-y-3 p-4 md:hidden">
                            {upgradeRequests.map((request) => (
                                <div key={request.id} className="space-y-2 rounded-lg border p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-sm font-medium">
                                            {request.from_tier} → {request.to_tier}
                                        </span>
                                        <StatusBadge status={request.status} />
                                    </div>
                                    <p className="text-muted-foreground text-sm">
                                        {formatMoney(Number(request.funded_amount))} of {formatMoney(Number(request.tier_price))} covered
                                    </p>
                                    {Number(request.shortfall) > 0 && (
                                        <Button asChild variant="secondary" size="sm" className="w-full">
                                            <Link href={`/deposits/new?amount=${request.shortfall}`}>Top up now</Link>
                                        </Button>
                                    )}
                                    {request.can_cancel && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className="w-full"
                                            disabled={cancellingId === request.id}
                                            onClick={() => cancelRequest(request.id)}
                                        >
                                            {cancellingId === request.id ? (
                                                <>
                                                    <LoaderCircle className="size-4 animate-spin" />
                                                    Cancelling…
                                                </>
                                            ) : (
                                                'Cancel'
                                            )}
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </div>
                    </>
                )}
            </PortalTableCard>
        </PortalLayout>
    );
}
