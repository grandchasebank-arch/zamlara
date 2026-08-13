import { PortalEmptyState } from '@/components/portal/portal-empty-state';
import { PortalIcon } from '@/components/portal/portal-icon';
import { useNotificationsDrawer } from '@/components/portal/notifications-drawer-context';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { portalFetch } from '@/lib/portal-fetch';
import { resolveNotificationKindIcon } from '@/lib/portal-icons';
import { cn } from '@/lib/utils';
import { type NotificationRow } from '@/types';
import { router } from '@inertiajs/react';
import { ArrowLeft, Loader2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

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

export function NotificationsDrawer() {
    const { t } = useTranslation('portal');
    const { open, closeDrawer } = useNotificationsDrawer();
    const [notifications, setNotifications] = useState<NotificationRow[]>([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [selectedId, setSelectedId] = useState<string | null>(null);

    const selected = notifications.find((notification) => notification.id === selectedId) ?? null;
    const unreadCount = notifications.filter((n) => n.unread).length;

    useEffect(() => {
        if (!open) {
            setSelectedId(null);
            return;
        }

        const controller = new AbortController();
        let cancelled = false;

        const load = async () => {
            setLoading(true);
            setError(null);

            try {
                const data = await portalFetch<{ notifications: NotificationRow[] }>('/notifications', {
                    signal: controller.signal,
                });

                if (!cancelled) {
                    setNotifications(data.notifications);
                    router.reload({ only: ['unreadNotificationCount'], preserveScroll: true, preserveState: true });
                }
            } catch (error) {
                if (cancelled || (error instanceof DOMException && error.name === 'AbortError')) {
                    return;
                }
                if (!cancelled) {
                    setError('Could not load notifications.');
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        };

        void load();

        return () => {
            cancelled = true;
            controller.abort();
        };
    }, [open]);

    const refreshUnreadCount = () => {
        router.reload({ only: ['unreadNotificationCount'] });
    };

    const markRead = async (id: string) => {
        setNotifications((current) =>
            current.map((notification) =>
                notification.id === id ? { ...notification, unread: false } : notification,
            ),
        );

        try {
            await portalFetch(`/notifications/${id}`, { method: 'PATCH' });
            refreshUnreadCount();
        } catch {
            setError('Could not mark notification as read.');
        }
    };

    const markAllRead = async () => {
        setNotifications((current) => current.map((notification) => ({ ...notification, unread: false })));

        try {
            await portalFetch('/notifications/read-all', { method: 'PATCH' });
            refreshUnreadCount();
        } catch {
            setError('Could not mark all notifications as read.');
        }
    };

    const openNotification = (notification: NotificationRow) => {
        setSelectedId(notification.id);

        if (notification.unread) {
            void markRead(notification.id);
        }
    };

    const unreadDescription =
        unreadCount === 0
            ? 'You have no unread notifications'
            : unreadCount === 1
              ? 'You have 1 unread notification'
              : `You have ${unreadCount} unread notifications`;

    return (
        <>
            <Sheet
                open={open}
                onOpenChange={(next) => {
                    if (!next) {
                        closeDrawer();
                    }
                }}
            >
                <SheetContent
                    side="right"
                    showClose={false}
                    className="portal-sheet-content z-[55] flex h-full w-full flex-col gap-0 border-l p-0 sm:max-w-md"
                >
                    <SheetHeader className="border-border space-y-0 border-b p-0 text-center">
                        <div className="relative flex items-center justify-center px-4 py-3">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="absolute left-2 w-fit gap-1.5"
                                onClick={closeDrawer}
                            >
                                <ArrowLeft className="size-4" />
                                Back
                            </Button>
                            <SheetTitle className="text-center text-xl">{t('pages.notifications')}</SheetTitle>
                            {unreadCount > 0 && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="absolute right-2"
                                    onClick={() => void markAllRead()}
                                >
                                    Mark all read
                                </Button>
                            )}
                        </div>
                        <SheetDescription className="border-border border-t px-4 py-2 text-center">
                            {unreadDescription}
                        </SheetDescription>
                    </SheetHeader>

                    <div className="min-h-0 flex-1 overflow-y-auto pb-[max(1rem,env(safe-area-inset-bottom))]">
                        {loading ? (
                            <div className="text-muted-foreground flex items-center justify-center gap-2 py-16 text-sm">
                                <Loader2 className="size-4 animate-spin" />
                                Loading…
                            </div>
                        ) : error ? (
                            <p className="text-destructive px-4 py-8 text-center text-sm">{error}</p>
                        ) : notifications.length === 0 ? (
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
                                                    'hover:bg-muted/50 flex w-full items-start gap-3 px-4 py-4 text-left transition-colors',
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
                    </div>
                </SheetContent>
            </Sheet>

            <Sheet
                open={selected !== null}
                onOpenChange={(next) => {
                    if (!next) {
                        setSelectedId(null);
                    }
                }}
            >
                <SheetContent
                    side="right"
                    showClose={false}
                    className="portal-sheet-content z-[60] flex w-full flex-col gap-0 border-l p-0 sm:max-w-md"
                >
                    <div className="border-border flex items-center border-b px-4 py-3">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="-ml-2 w-fit gap-1.5"
                            onClick={() => setSelectedId(null)}
                        >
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
                                        selected.icon
                                            ? 'bg-background ring-border ring-1'
                                            : 'bg-muted text-muted-foreground',
                                    )}
                                    aria-hidden
                                >
                                    <NotificationKindMark notification={selected} />
                                </span>
                            )}
                            <div className="min-w-0 space-y-1">
                                <SheetTitle className="text-left text-xl leading-snug">
                                    {selected?.title ?? 'Notification'}
                                </SheetTitle>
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
        </>
    );
}
