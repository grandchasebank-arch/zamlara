import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { BalanceHero } from '@/components/portal/balance-hero';
import { DepositMethodIcon } from '@/components/portal/deposit-method-icon';
import {
    PortalTable,
    PortalTableCard,
    PortalTableCell,
    PortalTableHead,
    PortalTableHeader,
    PortalTableRow,
    TableBody,
} from '@/components/portal/portal-table-card';
import { QuickActionTile } from '@/components/portal/quick-action-tile';
import { StatChip } from '@/components/portal/stat-chip';
import { StatusBadge } from '@/components/portal/status-badge';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type DepositRow, type SharedData, type UpgradeRequestRow } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface DashboardProps {
    upgradeRequests: UpgradeRequestRow[];
    recentDeposits: DepositRow[];
}

function formatMoney(value: string | number | undefined | null): string {
    return `$${Number(value ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
}

export default function Dashboard({ upgradeRequests, recentDeposits }: DashboardProps) {
    const { member, featureFlags, unreadNotificationCount, flash, portalTheme } = usePage<SharedData>().props;
    const dashboard = portalTheme.dashboard;
    const hero = dashboard.hero;

    const statValues: Record<string, { value: string; hint?: string }> = {
        wallet: {
            value: member ? formatMoney(member.wallet_balance) : '—',
            hint: member ? undefined : 'Link a member profile',
        },
        tier: {
            value: member?.tier ?? '—',
            hint: member?.display_level,
        },
        status: {
            value: member ? member.status.toLowerCase() : '—',
            hint: member ? `Role: ${member.role}` : undefined,
        },
        notifications: {
            value: String(unreadNotificationCount),
            hint: 'Unread messages',
        },
    };

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Dashboard"
            description={member ? `${hero.greeting_prefix} — ${member.tier} member` : 'Your membership overview and recent activity'}
            page="dashboard"
        >
            <Head title="Dashboard" />

            <div className="space-y-6">
                {flash.error && (
                    <Alert variant="destructive">
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                {!member && (
                    <Alert>
                        <AlertDescription>
                            No member profile is linked to this account. Portal pages like Upgrades and Profile require a member record.
                            Contact support or ask an admin to link your account.
                        </AlertDescription>
                    </Alert>
                )}

                <div className="hidden gap-4 lg:grid lg:grid-cols-4">
                    {dashboard.stats.map((stat) => {
                        const resolved = statValues[stat.key] ?? { value: '—' };

                        return (
                            <StatChip
                                key={stat.key}
                                label={stat.label}
                                value={resolved.value}
                                hint={resolved.hint}
                                tone={stat.tone}
                                icon={stat.icon}
                            />
                        );
                    })}
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div className="space-y-6 lg:col-span-2">
                        {member && (
                            <BalanceHero
                                greeting={hero.greeting_prefix}
                                memberName={member.name}
                                balanceLabel={hero.balance_label}
                                balance={formatMoney(member.wallet_balance)}
                                status={member.status}
                                tier={member.display_level}
                                primaryCta={hero.primary_cta}
                                secondaryCta={hero.secondary_cta}
                            />
                        )}

                        {dashboard.quick_actions.length > 0 && (
                            <Card className="border-border/80 shadow-sm">
                                <CardHeader>
                                    <CardTitle className="text-xl">{dashboard.quick_actions_title}</CardTitle>
                                    <CardDescription>{dashboard.quick_actions_subtitle}</CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                                        {dashboard.quick_actions.map((action) => (
                                            <QuickActionTile
                                                key={action.key}
                                                label={action.label ?? action.title ?? action.key}
                                                description={action.description}
                                                href={action.href ?? action.url ?? '#'}
                                                icon={action.icon}
                                                tone={action.tone}
                                            />
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        )}

                        {featureFlags.floating_upgrade_cta && member && (
                            <Card className="border-primary/20 bg-primary/5">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <ArrowUpRight className="size-4" />
                                        Upgrade available
                                    </CardTitle>
                                    <CardDescription>
                                        Your current tier is {member.tier}. Explore higher membership levels.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <Button asChild size="sm">
                                        <Link href="/upgrades">View upgrade options</Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        )}
                    </div>

                    <div className="space-y-6">
                        <PortalTableCard
                            title="Recent Transactions"
                            description="Latest wallet funding activity"
                            headerAction={
                                member ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/deposits/history">See all</Link>
                                    </Button>
                                ) : undefined
                            }
                            isEmpty={member !== null && recentDeposits.length === 0}
                            emptyMessage={member ? 'No deposits yet.' : 'Link a member profile to see deposits.'}
                            emptyAction={
                                member ? (
                                    <Button asChild size="sm">
                                        <Link href="/deposits/new">Start a deposit</Link>
                                    </Button>
                                ) : undefined
                            }
                        >
                            {member && recentDeposits.length > 0 && (
                                <PortalTable>
                                    <PortalTableHeader>
                                        <PortalTableRow>
                                            <PortalTableHead>Method</PortalTableHead>
                                            <PortalTableHead>Amount</PortalTableHead>
                                            <PortalTableHead>Status</PortalTableHead>
                                        </PortalTableRow>
                                    </PortalTableHeader>
                                    <TableBody>
                                        {recentDeposits.map((deposit) => (
                                            <PortalTableRow key={deposit.id}>
                                                <PortalTableCell>
                                                    <Link href={`/deposits/${deposit.id}`} className="flex min-w-0">
                                                        <DepositMethodIcon
                                                            icon={deposit.method_icon}
                                                            label={deposit.method_label}
                                                            date={deposit.created_at ? new Date(deposit.created_at).toLocaleDateString() : undefined}
                                                        />
                                                    </Link>
                                                </PortalTableCell>
                                                <PortalTableCell className="tabular-nums">
                                                    {formatMoney(deposit.amount)}
                                                </PortalTableCell>
                                                <PortalTableCell>
                                                    <StatusBadge status={deposit.status} />
                                                </PortalTableCell>
                                            </PortalTableRow>
                                        ))}
                                    </TableBody>
                                </PortalTable>
                            )}
                        </PortalTableCard>

                        <PortalTableCard
                            title="Recent upgrades"
                            description="Your latest tier upgrade activity"
                            headerAction={
                                member ? (
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/upgrades">See all</Link>
                                    </Button>
                                ) : undefined
                            }
                            isEmpty={member !== null && upgradeRequests.length === 0}
                            emptyMessage={member ? 'No upgrade requests yet.' : 'Link a member profile to see upgrade activity.'}
                            emptyAction={
                                member ? (
                                    <Button asChild size="sm" variant="outline">
                                        <Link href="/upgrades">Request an upgrade</Link>
                                    </Button>
                                ) : undefined
                            }
                        >
                            {member && upgradeRequests.length > 0 && (
                                <PortalTable>
                                    <PortalTableHeader>
                                        <PortalTableRow>
                                            <PortalTableHead>From</PortalTableHead>
                                            <PortalTableHead>To</PortalTableHead>
                                            <PortalTableHead>Funding</PortalTableHead>
                                            <PortalTableHead>Status</PortalTableHead>
                                        </PortalTableRow>
                                    </PortalTableHeader>
                                    <TableBody>
                                        {upgradeRequests.map((request) => (
                                            <PortalTableRow key={request.id}>
                                                <PortalTableCell>{request.from_tier}</PortalTableCell>
                                                <PortalTableCell>{request.to_tier}</PortalTableCell>
                                                <PortalTableCell>
                                                    ${Number(request.funded_amount).toLocaleString()} / $
                                                    {Number(request.tier_price).toLocaleString()}
                                                </PortalTableCell>
                                                <PortalTableCell>
                                                    <StatusBadge status={request.status} />
                                                </PortalTableCell>
                                            </PortalTableRow>
                                        ))}
                                    </TableBody>
                                </PortalTable>
                            )}
                        </PortalTableCard>
                    </div>
                </div>
            </div>
        </PortalLayout>
    );
}
