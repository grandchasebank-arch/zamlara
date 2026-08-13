import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { toast } from '@/lib/toast';
import { type SharedData } from '@/types';

/**
 * Maps Inertia flash success/error into Sonner toasts once per flash value.
 * Keep destructive/blocking errors as page Alerts where the form must stay visible;
 * this covers transient confirmations after redirects.
 */
export function FlashToaster() {
    const { flash } = usePage<SharedData>().props;
    const lastSuccess = useRef<string | null>(null);
    const lastError = useRef<string | null>(null);

    useEffect(() => {
        if (flash.success && flash.success !== lastSuccess.current) {
            lastSuccess.current = flash.success;
            toast.success(flash.success);
        }

        if (flash.error && flash.error !== lastError.current) {
            lastError.current = flash.error;
            toast.error(flash.error);
        }
    }, [flash.success, flash.error]);

    return null;
}
