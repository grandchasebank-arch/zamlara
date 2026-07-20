import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * True after an Inertia GET visit has been in-flight longer than `delayMs`.
 * Skips form POSTs (those use button/upload progress) and short navigations
 * so skeletons don’t flash on fast loads.
 */
export function useDelayedInertiaVisit(delayMs = 350): boolean {
    const [showSkeleton, setShowSkeleton] = useState(false);

    useEffect(() => {
        let timer: number | undefined;

        const clear = () => {
            if (timer !== undefined) {
                window.clearTimeout(timer);
                timer = undefined;
            }
            setShowSkeleton(false);
        };

        const removeStart = router.on('start', (event) => {
            const visit = event.detail.visit;
            const method = visit.method.toLowerCase();

            // Form submits use button/upload progress; partial/async reloads (polls) keep current UI.
            if (method !== 'get' || (visit.only?.length ?? 0) > 0 || visit.prefetch || visit.async) {
                return;
            }

            clear();
            timer = window.setTimeout(() => setShowSkeleton(true), delayMs);
        });

        const removeFinish = router.on('finish', clear);
        const removeCancel = router.on('cancel', clear);
        const removeError = router.on('error', clear);

        return () => {
            clear();
            removeStart();
            removeFinish();
            removeCancel();
            removeError();
        };
    }, [delayMs]);

    return showSkeleton;
}
