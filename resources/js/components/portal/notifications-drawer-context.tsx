import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';

interface NotificationsDrawerContextValue {
    open: boolean;
    openDrawer: () => void;
    closeDrawer: () => void;
}

const NotificationsDrawerContext = createContext<NotificationsDrawerContextValue | null>(null);

export function NotificationsDrawerProvider({ children }: { children: ReactNode }) {
    const [open, setOpen] = useState(false);

    const openDrawer = useCallback(() => setOpen(true), []);
    const closeDrawer = useCallback(() => setOpen(false), []);

    const value = useMemo(
        () => ({ open, openDrawer, closeDrawer }),
        [open, openDrawer, closeDrawer],
    );

    return <NotificationsDrawerContext.Provider value={value}>{children}</NotificationsDrawerContext.Provider>;
}

export function useNotificationsDrawer(): NotificationsDrawerContextValue {
    const context = useContext(NotificationsDrawerContext);

    if (!context) {
        throw new Error('useNotificationsDrawer must be used within NotificationsDrawerProvider');
    }

    return context;
}
