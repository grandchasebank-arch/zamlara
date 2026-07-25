import { useNotificationsDrawer } from '@/components/portal/notifications-drawer-context';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useTranslation } from 'react-i18next';

export function NotificationBellLink({ className }: { className?: string }) {
    const { t } = useTranslation('portal');
    const { openDrawer } = useNotificationsDrawer();
    const { unreadNotificationCount } = usePage<SharedData>().props;
    const label = t('nav.notifications');
    const unread = Number(unreadNotificationCount) || 0;

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className={cn('relative size-10 shrink-0 overflow-visible rounded-full', className)}
            aria-label={unread > 0 ? `${label} (${unread} unread)` : label}
            onClick={openDrawer}
        >
            <Bell className="size-5" />
            {unread > 0 && (
                <span
                    className="bg-destructive text-destructive-foreground ring-background absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[9px] font-semibold ring-2"
                    aria-hidden
                >
                    {unread > 9 ? '9+' : unread}
                </span>
            )}
        </Button>
    );
}
