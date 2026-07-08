import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { CalloutCard } from '@/components/portal/callout-card';
import { PageHero } from '@/components/portal/page-hero';
import { SelectableCard } from '@/components/portal/selectable-card';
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
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData, type UpgradeRequestRow } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { ArrowUpRight, Info, Sparkles } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Upgrades', href: '/upgrades' }];

interface TierOption {
    name: string;
    label: string;
    price: string;
    rank: number;
}

interface UpgradesProps {
    upgradeRequests: (UpgradeRequestRow & { can_cancel: boolean })[];
    availableTiers: TierOption[];
    upgradeEnabled: boolean;
}

export default function Upgrades({ upgradeRequests, availableTiers, upgradeEnabled }: UpgradesProps) {
    const { member, flash } = usePage<SharedData>().props;

    const { data, setData, post, processing, errors, reset } = useForm({
        to_tier: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/upgrades', { onSuccess: () => reset('to_tier') });
    };

    const cancelRequest = (id: string) => {
        router.delete(`/upgrades/${id}`);
    };

    const heroDescription = member ? `Current tier: ${member.tier}` : undefined;

    return (
        <PortalLayout breadcrumbs={breadcrumbs} title="Upgrades" description="Request a membership tier upgrade" maxWidth="4xl">
            <Head title="Upgrades" />

            {flash.success && (
                <Alert>
                    <AlertDescription>{flash.success}</AlertDescription>
                </Alert>
            )}

            <Card className="overflow-hidden border shadow-md">
                <PageHero icon={ArrowUpRight} title="Request upgrade" description={heroDescription} />
                <CardContent className="space-y-6 p-6 md:p-8">
                    {!upgradeEnabled ? (
                        <p className="text-sm text-muted-foreground">Upgrades are temporarily disabled.</p>
                    ) : availableTiers.length === 0 ? (
                        <p className="text-sm text-muted-foreground">You are already at the highest available tier.</p>
                    ) : (
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {availableTiers.map((tier) => (
                                    <SelectableCard
                                        key={tier.name}
                                        selected={data.to_tier === tier.name}
                                        onSelect={() => setData('to_tier', tier.name)}
                                        title={tier.label}
                                        description={tier.price}
                                        icon={
                                            <div className="flex size-10 items-center justify-center rounded-full bg-primary/10">
                                                <Sparkles className="size-5 text-primary" />
                                            </div>
                                        }
                                    />
                                ))}
                            </div>
                            <InputError message={errors.to_tier} />
                            <Button
                                type="submit"
                                disabled={processing || !data.to_tier}
                                className={cn('w-full sm:w-auto', !data.to_tier && 'opacity-60')}
                            >
                                Submit request
                            </Button>
                        </form>
                    )}
                    <InputError message={errors.portal} />
                    <CalloutCard icon={Info} title="After you submit">
                        Upload payment receipts on the Receipts page to complete your upgrade request.
                    </CalloutCard>
                </CardContent>
            </Card>

            <PortalTableCard
                title="Your requests"
                description="Track and cancel in-flight upgrade requests."
                isEmpty={upgradeRequests.length === 0}
                emptyMessage="No upgrade requests yet."
            >
                {upgradeRequests.length > 0 && (
                    <>
                        <div className="hidden md:block">
                            <PortalTable>
                                <PortalTableHeader>
                                    <PortalTableRow>
                                        <PortalTableHead>From</PortalTableHead>
                                        <PortalTableHead>To</PortalTableHead>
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
                                                <StatusBadge status={request.status} />
                                            </PortalTableCell>
                                            <PortalTableCell className="text-right">
                                                {request.can_cancel && (
                                                    <Button variant="outline" size="sm" onClick={() => cancelRequest(request.id)}>
                                                        Cancel
                                                    </Button>
                                                )}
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
                                    {request.can_cancel && (
                                        <Button variant="outline" size="sm" className="w-full" onClick={() => cancelRequest(request.id)}>
                                            Cancel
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
