import { cn } from '@/lib/utils';
import { Check, Circle, X } from 'lucide-react';

type TimelineTone = 'complete' | 'current' | 'upcoming' | 'failed';

interface TimelineStep {
    key: string;
    label: string;
    description: string;
    tone: TimelineTone;
}

interface PaymentTimelineProps {
    status: string;
    submittedAt?: string | null;
    className?: string;
}

function formatWhen(value?: string | null): string | null {
    if (!value) {
        return null;
    }

    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function buildSteps(status: string, submittedAt?: string | null): TimelineStep[] {
    const normalized = status.toLowerCase();
    const submittedWhen = formatWhen(submittedAt);
    const isRejected = ['rejected', 'cancelled'].includes(normalized);
    const isConfirmed = ['confirmed', 'approved', 'accepted'].includes(normalized);
    const isReview = ['under_review', 'pending', 'awaiting', 'submitted'].some((key) =>
        normalized.includes(key),
    );

    const submitted: TimelineStep = {
        key: 'submitted',
        label: 'Submitted',
        description: submittedWhen ? `Request received · ${submittedWhen}` : 'Deposit request received',
        tone: 'complete',
    };

    if (isRejected) {
        return [
            submitted,
            {
                key: 'review',
                label: 'In review',
                description: 'Payment details were checked',
                tone: 'complete',
            },
            {
                key: 'rejected',
                label: normalized === 'cancelled' ? 'Cancelled' : 'Rejected',
                description: 'This deposit was not credited. Start a new deposit or contact support.',
                tone: 'failed',
            },
        ];
    }

    if (isConfirmed) {
        return [
            submitted,
            {
                key: 'review',
                label: 'In review',
                description: 'Payment details were verified',
                tone: 'complete',
            },
            {
                key: 'confirmed',
                label: 'Confirmed',
                description: 'Funds credited to your account balance',
                tone: 'complete',
            },
        ];
    }

    // Pending / under review (and any unknown in-progress state)
    const inReview = normalized === 'under_review' || isReview;

    return [
        submitted,
        {
            key: 'review',
            label: 'In review',
            description: inReview
                ? 'We are confirming your payment — you will be notified'
                : 'Waiting for review',
            tone: 'current',
        },
        {
            key: 'confirmed',
            label: 'Confirmed',
            description: 'Funds appear here once approved',
            tone: 'upcoming',
        },
    ];
}

function StepIcon({ tone }: { tone: TimelineTone }) {
    if (tone === 'failed') {
        return <X className="size-3.5" strokeWidth={2.5} />;
    }

    if (tone === 'complete') {
        return <Check className="size-3.5" strokeWidth={2.5} />;
    }

    if (tone === 'current') {
        return <Circle className="size-2.5 fill-current" />;
    }

    return <Circle className="size-2.5" />;
}

const toneClasses: Record<TimelineTone, string> = {
    complete:
        'border-green-600 bg-green-600 text-white dark:border-green-500 dark:bg-green-500',
    current:
        'border-yellow-500 bg-background text-yellow-700 ring-4 ring-yellow-500/20 dark:border-yellow-400 dark:text-yellow-300 dark:ring-yellow-400/20',
    upcoming: 'border-muted-foreground/30 bg-background text-muted-foreground',
    failed: 'border-red-600 bg-red-600 text-white dark:border-red-500 dark:bg-red-500',
};

const labelClasses: Record<TimelineTone, string> = {
    complete: 'text-green-700 dark:text-green-400',
    current: 'text-yellow-800 dark:text-yellow-300',
    upcoming: 'text-muted-foreground',
    failed: 'text-red-700 dark:text-red-400',
};

const connectorClasses: Record<TimelineTone, string> = {
    complete: 'bg-green-600 dark:bg-green-500',
    current: 'bg-yellow-500/40 dark:bg-yellow-400/40',
    upcoming: 'bg-border',
    failed: 'bg-red-600 dark:bg-red-500',
};

/** Vertical status tracker for deposit / payment documents. */
export function PaymentTimeline({ status, submittedAt, className }: PaymentTimelineProps) {
    const steps = buildSteps(status, submittedAt);

    return (
        <ol className={cn('space-y-0', className)} aria-label="Payment status">
            {steps.map((step, index) => {
                const isLast = index === steps.length - 1;

                return (
                    <li key={step.key} className="relative flex gap-3">
                        <div className="flex w-6 shrink-0 flex-col items-center">
                            <span
                                className={cn(
                                    'flex size-6 items-center justify-center rounded-full border-2',
                                    toneClasses[step.tone],
                                )}
                                aria-hidden
                            >
                                <StepIcon tone={step.tone} />
                            </span>
                            {!isLast && (
                                <span
                                    className={cn('mt-1 min-h-6 w-0.5 flex-1', connectorClasses[step.tone])}
                                    aria-hidden
                                />
                            )}
                        </div>
                        <div className={cn('min-w-0 pb-5', isLast && 'pb-0')}>
                            <p className={cn('text-sm font-semibold', labelClasses[step.tone])}>{step.label}</p>
                            <p className="text-muted-foreground mt-0.5 text-sm">{step.description}</p>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
