import { PortalEmptyState } from '@/components/portal/portal-empty-state';
import { PortalIcon } from '@/components/portal/portal-icon';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import PortalLayout from '@/layouts/portal/portal-layout';
import { resolveNotificationKindIcon } from '@/lib/portal-icons';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type NotificationRow, type SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Notifications', href: '/notifications' }];

interface NotificationsProps {
    notifications: NotificationRow[];
}

function formatNotificationDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const now = new Date();
    const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const startOfTarget = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const dayDiff = Math.round((startOfToday.getTime() - startOfTarget.getTime()) / 86_400_000);

    if (dayDiff === 0) {
        return date.toLocaleTimeString(undefined, {
            hour: 'numeric',
            minute: '2-digit',
        });
    }

    if (dayDiff === 1) {
        return 'Yesterday';
    }

    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const year = String(date.getFullYear()).slice(-2);

    return `${month}/${day}/${year}`;
}

function NotificationKindMark({ notification }: { notification: NotificationRow }) {
    if (notification.icon) {
        return <PortalIcon icon={notification.icon} size={20} />;
    }

    const KindIcon = resolveNotificationKindIcon(notification.kind);

    return <KindIcon className="size-4" />;
}

export default function Notifications({ notifications }: NotificationsProps) {
    const { flash } = usePage<SharedData>().props;
    const [selectedId, setSelectedId] = useState<string | null>(null);

    const selected = notifications.find((notification) => notification.id === selectedId) ?? null;
    const unreadCount = notifications.filter((n) => n.unread).length;

    const markRead = (id: string) => {
        router.patch(`/notifications/${id}`, {}, { preserveScroll: true, preserveState: true });
    };

    const markAllRead = () => {
        router.patch('/notifications/read-all', {}, { preserveScroll: true });
    };

    const openNotification = (notification: NotificationRow) => {
        setSelectedId(notification.id);

        if (notification.unread) {
            markRead(notification.id);
        }
    };

    const closeDrawer = () => {
        setSelectedId(null);
    };

    const unreadDescription =
        unreadCount === 0
            ? 'You have no unread notifications'
            : unreadCount === 1
              ? 'You have 1 unread notification'
              : `You have ${unreadCount} unread notifications`;

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Notifications"
            description={unreadDescription}
            page="notifications"
            headerActions={
                unreadCount > 0 ? (
                    <Button variant="outline" size="sm" onClick={markAllRead}>
                        Mark all read
                    </Button>
                ) : undefined
            }
        >
            <Head title="Notifications" />

            {flash.error && (
                <Alert variant="destructive">
                    <AlertDescription>{flash.error}</AlertDescription>
                </Alert>
            )}

            <Card>
                <CardContent className="p-0">
                    {notifications.length === 0 ? (
                        <PortalEmptyState
                            illustration="notifications"
                            title="No notifications yet"
                            message="Updates about deposits, upgrades, and account activity will show up here."
                            className="py-12"
                        />
                    ) : (
                        <ul className="divide-border divide-y">
                            {notifications.map((notification) => {
                                const isActive = selectedId === notification.id;

                                return (
                                    <li key={notification.id}>
                                        <button
                                            type="button"
                                            onClick={() => openNotification(notification)}
                                            className={cn(
                                                'hover:bg-muted/50 flex w-full items-start gap-3 px-4 py-4 text-left transition-colors sm:px-6',
                                                isActive && 'bg-muted/40',
                                                notification.unread && 'bg-primary/5',
                                            )}
                                        >
                                            <span
                                                className={cn(
                                                    'mt-1 flex size-9 shrink-0 items-center justify-center rounded-full',
                                                    notification.icon
                                                        ? 'bg-background ring-border ring-1'
                                                        : notification.unread
                                                          ? 'bg-primary/15 text-primary'
                                                          : 'bg-muted text-muted-foreground',
                                                )}
                                                aria-hidden
                                            >
                                                <NotificationKindMark notification={notification} />
                                            </span>
                                            <span className="flex min-w-0 flex-1 items-start gap-3">
                                                <span className="min-w-0 flex-1 space-y-1">
                                                    <span
                                                        className={cn(
                                                            'block text-sm',
                                                            notification.unread ? 'font-semibold' : 'font-medium',
                                                        )}
                                                    >
                                                        {notification.title}
                                                    </span>
                                                    <span className="text-muted-foreground line-clamp-2 text-xs leading-relaxed">
                                                        {notification.message}
                                                    </span>
                                                </span>
                                                <span className="flex shrink-0 flex-col items-end gap-1 pt-0.5">
                                                    {notification.unread && (
                                                        <Badge className="h-5 border-transparent bg-blue-100 px-1.5 text-[10px] text-blue-700 hover:bg-blue-100 dark:bg-blue-950 dark:text-blue-300 dark:hover:bg-blue-950">
                                                            Unread
                                                        </Badge>
                                                    )}
                                                    <span className="text-muted-foreground text-[11px] whitespace-nowrap">
                                                        {formatNotificationDate(notification.created_at)}
                                                    </span>
                                                </span>
                                            </span>
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <Sheet
                open={selected !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeDrawer();
                    }
                }}
            >
                <SheetContent
                    side="right"
                    showClose={false}
                    className="z-[60] flex w-full flex-col gap-0 border-l p-0 sm:max-w-md"
                >
                    <div className="border-border flex items-center border-b px-4 py-3">
                        <Button type="button" variant="ghost" size="sm" className="-ml-2 w-fit gap-1.5" onClick={closeDrawer}>
                            <ArrowLeft className="size-4" />
                            Back
                        </Button>
                    </div>

                    <SheetHeader className="border-border space-y-0 border-b p-0 text-left">
                        <div className="flex items-start gap-3 px-4 py-4">
                            {selected && (
                                <span
                                    className={cn(
                                        'mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-full',
                                        selected.icon ? 'bg-background ring-border ring-1' : 'bg-muted text-muted-foreground',
                                    )}
                                    aria-hidden
                                >
                                    <NotificationKindMark notification={selected} />
                                </span>
                            )}
                            <div className="min-w-0 space-y-1">
                                <SheetTitle className="text-left text-xl leading-snug">{selected?.title ?? 'Notification'}</SheetTitle>
                                <SheetDescription className="text-left">
                                    {selected ? formatNotificationDate(selected.created_at) : ''}
                                </SheetDescription>
                            </div>
                        </div>
                    </SheetHeader>

                    <div className="flex-1 overflow-y-auto px-4 py-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                        <p className="text-sm leading-relaxed whitespace-pre-wrap">{selected?.message}</p>
                    </div>
                </SheetContent>
            </Sheet>
        </PortalLayout>
    );
}
