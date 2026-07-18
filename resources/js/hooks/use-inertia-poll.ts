import { router } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Soft-reloads Inertia props on an interval while `enabled` is true.
 * Used so review statuses (deposits, etc.) update without a full page refresh.
 */
export function useInertiaPoll(enabled: boolean, only: string[], intervalMs = 5000): void {
    useEffect(() => {
        if (!enabled || only.length === 0) {
            return;
        }

        const id = window.setInterval(() => {
            router.reload({
                only,
                preserveScroll: true,
                preserveState: true,
            });
        }, intervalMs);

        return () => window.clearInterval(id);
    }, [enabled, intervalMs, only.join('|')]);
}
