import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type NotificationRow, type SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Notifications', href: '/notifications' }];

interface NotificationsProps {
    notifications: NotificationRow[];
}

export default function Notifications({ notifications }: NotificationsProps) {
    const { flash } = usePage<SharedData>().props;
    const unreadCount = notifications.filter((n) => n.unread).length;

    const markRead = (id: string) => {
        router.patch(`/notifications/${id}`);
    };

    const markAllRead = () => {
        router.patch('/notifications/read-all');
    };

    const unreadDescription =
        unreadCount === 0
            ? 'You have no unread notifications'
            : unreadCount === 1
              ? 'You have 1 unread notification'
              : `You have ${unreadCount} unread notifications`;

    return (
        <PortalLayout breadcrumbs={breadcrumbs} title="Notifications" description={unreadDescription} maxWidth="7xl">
            <Head title="Notifications" />

            {flash.success && (
                <Alert>
                    <AlertDescription>{flash.success}</AlertDescription>
                </Alert>
            )}

            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle>Notifications</CardTitle>
                        <CardDescription>{unreadCount} unread</CardDescription>
                    </div>
                    {unreadCount > 0 && (
                        <Button variant="outline" size="sm" onClick={markAllRead}>
                            Mark all read
                        </Button>
                    )}
                </CardHeader>
                <CardContent>
                    {notifications.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No notifications yet.</p>
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Title</TableHead>
                                    <TableHead>Type</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Date</TableHead>
                                    <TableHead className="text-right">Action</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {notifications.map((notification) => (
                                    <TableRow key={notification.id}>
                                        <TableCell>
                                            <div className="font-medium">{notification.title}</div>
                                            <div className="text-xs text-muted-foreground">{notification.message}</div>
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="outline">{notification.kind}</Badge>
                                        </TableCell>
                                        <TableCell>
                                            {notification.unread ? (
                                                <Badge>Unread</Badge>
                                            ) : (
                                                <Badge variant="secondary">Read</Badge>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {notification.created_at
                                                ? new Date(notification.created_at).toLocaleDateString()
                                                : '—'}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {notification.unread && (
                                                <Button variant="outline" size="sm" onClick={() => markRead(notification.id)}>
                                                    Mark read
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </CardContent>
            </Card>
        </PortalLayout>
    );
}
