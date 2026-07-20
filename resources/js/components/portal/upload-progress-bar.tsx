import { cn } from '@/lib/utils';

interface UploadProgressBarProps {
    /** 0–100. When null/undefined, the bar is hidden. */
    percentage?: number | null;
    label?: string;
    className?: string;
}

/**
 * File-upload progress for Inertia FormData visits (router.post / useForm.progress).
 * Prefer this over a full-page spinner for proof/receipt uploads.
 */
export function UploadProgressBar({ percentage, label = 'Uploading…', className }: UploadProgressBarProps) {
    if (percentage == null || Number.isNaN(percentage)) {
        return null;
    }

    const value = Math.max(0, Math.min(100, Math.round(percentage)));

    return (
        <div className={cn('space-y-1.5', className)} role="progressbar" aria-valuenow={value} aria-valuemin={0} aria-valuemax={100}>
            <div className="text-muted-foreground flex items-center justify-between text-xs">
                <span>{label}</span>
                <span className="tabular-nums">{value}%</span>
            </div>
            <div className="bg-muted h-2 overflow-hidden rounded-full">
                <div className="bg-primary h-full rounded-full transition-[width] duration-150 ease-out" style={{ width: `${value}%` }} />
            </div>
        </div>
    );
}
