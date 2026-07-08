import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type SharedData, type UpgradeRequestRow } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Bell, Shield, Sparkles, Trophy, Users } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface DashboardProps {
    upgradeRequests: UpgradeRequestRow[];
}

export default function Dashboard({ upgradeRequests }: DashboardProps) {
    const { member, featureFlags, unreadNotificationCount, flash } = usePage<SharedData>().props;

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Dashboard"
            description={member ? `Welcome back — ${member.tier} member` : 'Your membership overview and recent activity'}
            maxWidth="7xl"
        >
            <Head title="Dashboard" />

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

            <div className="grid gap-4 md:grid-cols-3">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">Membership</CardTitle>
                        <Shield className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        {member ? (
                            <>
                                <div className="text-2xl font-bold">{member.tier}</div>
                                <p className="text-xs text-muted-foreground">{member.display_level}</p>
                            </>
                        ) : (
                            <p className="text-sm text-muted-foreground">Not linked</p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">Status</CardTitle>
                        <Sparkles className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        {member ? (
                            <>
                                <div className="text-2xl font-bold capitalize">{member.status.toLowerCase()}</div>
                                <p className="text-xs text-muted-foreground">Role: {member.role}</p>
                            </>
                        ) : (
                            <p className="text-sm text-muted-foreground">Unavailable</p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">Notifications</CardTitle>
                        <Bell className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{unreadNotificationCount}</div>
                        <p className="text-xs text-muted-foreground">Unread messages</p>
                    </CardContent>
                </Card>
            </div>

            {member && (
                <div className="grid gap-4 md:grid-cols-2">
                    {featureFlags.network_teaser && (
                        <Card className="border shadow-sm">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Users className="size-4 text-primary" />
                                    Community network
                                </CardTitle>
                                <CardDescription>Connect with members in your tier and beyond.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <p className="text-sm text-muted-foreground">
                                    Your {member.tier} network is growing. Explore member connections and shared opportunities.
                                </p>
                            </CardContent>
                        </Card>
                    )}

                    {featureFlags.rewards_teaser && (
                        <Card className="border shadow-sm">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Trophy className="size-4 text-primary" />
                                    Rewards progress
                                </CardTitle>
                                <CardDescription>Track milestones on your membership journey.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <div className="h-2 overflow-hidden rounded-full bg-muted">
                                    <div className="h-full w-2/5 rounded-full bg-primary" />
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {member.display_level} — keep upgrading to unlock more rewards.
                                </p>
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {featureFlags.floating_upgrade_cta && member && (
                <Card className="border-primary/20 bg-primary/5">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ArrowUpRight className="size-4" />
                            Upgrade available
                        </CardTitle>
                        <CardDescription>Your current tier is {member.tier}. Explore higher membership levels.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Button asChild size="sm">
                            <Link href="/upgrades">View upgrade options</Link>
                        </Button>
                    </CardContent>
                </Card>
            )}

            <PortalTableCard
                title="Recent upgrade requests"
                description="Your latest tier upgrade activity"
                isEmpty={member !== null && upgradeRequests.length === 0}
                emptyMessage={member ? 'No upgrade requests yet.' : 'Link a member profile to see upgrade activity.'}
            >
                {member && upgradeRequests.length > 0 && (
                    <PortalTable>
                        <PortalTableHeader>
                            <PortalTableRow>
                                <PortalTableHead>From</PortalTableHead>
                                <PortalTableHead>To</PortalTableHead>
                                <PortalTableHead>Status</PortalTableHead>
                                <PortalTableHead className="text-right">Paid</PortalTableHead>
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
                                        ${Number(request.amount_paid).toLocaleString()} / ${Number(request.total_amount).toLocaleString()}
                                    </PortalTableCell>
                                </PortalTableRow>
                            ))}
                        </TableBody>
                    </PortalTable>
                )}
            </PortalTableCard>
        </PortalLayout>
    );
}
