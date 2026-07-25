import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { useNotificationsDrawer } from '@/components/portal/notifications-drawer-context';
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
                    { title: 'Login & security', url: '/settings/password', icon: Settings },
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
                { title: 'Login & security', url: '/settings/password', icon: Settings },
            ],
        },
    ];
}

export function AppSidebar() {
    const { unreadNotificationCount, featureFlags, member } = usePage<SharedData>().props;
    const { openDrawer } = useNotificationsDrawer();
    const navGroups = buildNavGroups(featureFlags ?? {}, member !== null);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="px-2 py-3 group-data-[collapsible=icon]:hidden">
                <Link
                    href="/dashboard"
                    className="flex min-w-0 items-center gap-3 rounded-md px-2 py-1.5 outline-hidden ring-sidebar-ring focus-visible:ring-2"
                >
                    <AppLogo />
                </Link>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                {member && (
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton onClick={openDrawer}>
                                <Bell className="size-4" />
                                <span>Notifications</span>
                                {unreadNotificationCount > 0 && (
                                    <Badge variant="secondary" className="ml-auto">
                                        {unreadNotificationCount}
                                    </Badge>
                                )}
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
