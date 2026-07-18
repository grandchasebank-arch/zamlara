import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Badge } from '@/components/ui/badge';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavGroup, type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Bell, FileUp, LayoutGrid, Settings, User, Wallet } from 'lucide-react';
import AppLogo from './app-logo';

const footerNavItems: NavItem[] = [];

function buildNavGroups(featureFlags: Record<string, boolean>, hasMember: boolean): NavGroup[] {
    if (!hasMember) {
        return [
            {
                title: 'Main Menu',
                items: [
                    { title: 'Dashboard', url: '/dashboard', icon: LayoutGrid },
                    { title: 'Account settings', url: '/settings/profile', icon: Settings },
                ],
            },
        ];
    }

    const membershipItems: NavItem[] = [
        { title: 'Deposits', url: '/deposits', icon: Wallet },
        { title: 'Upgrades', url: '/upgrades', icon: ArrowUpRight },
    ];

    if (featureFlags.receipt_upload) {
        membershipItems.push({ title: 'Receipts', url: '/receipts', icon: FileUp });
    }

    return [
        {
            title: 'Main Menu',
            items: [{ title: 'Dashboard', url: '/dashboard', icon: LayoutGrid }],
        },
        {
            title: 'Membership',
            items: membershipItems,
        },
        {
            title: 'Account',
            items: [
                { title: 'Profile', url: '/profile', icon: User },
                { title: 'Notifications', url: '/notifications', icon: Bell },
                { title: 'Account settings', url: '/settings/profile', icon: Settings },
            ],
        },
    ];
}

export function AppSidebar() {
    const { unreadNotificationCount, featureFlags, member } = usePage<SharedData>().props;
    const navGroups = buildNavGroups(featureFlags ?? {}, member !== null);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                {unreadNotificationCount > 0 && (
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton asChild>
                                <Link href="/notifications">
                                    <Bell className="size-4" />
                                    <span>Unread</span>
                                    <Badge variant="secondary" className="ml-auto">
                                        {unreadNotificationCount}
                                    </Badge>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                )}
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
