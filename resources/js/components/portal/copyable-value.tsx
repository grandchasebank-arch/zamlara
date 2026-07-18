import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { Check, Copy } from 'lucide-react';
import { useEffect, useState } from 'react';

interface CopyableValueProps {
    label: string;
    value: string;
    className?: string;
    /** When false, shows label/value only (no copy control). */
    copyable?: boolean;
}

async function copyText(value: string): Promise<boolean> {
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(value);

            return true;
        }
    } catch {
        // fall through
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = value;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(textarea);

        return ok;
    } catch {
        return false;
    }
}

/** Label + value with optional one-click copy — for pay-to details. */
export function CopyableValue({ label, value, className, copyable = true }: CopyableValueProps) {
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        if (!copied) {
            return;
        }

        const timer = window.setTimeout(() => setCopied(false), 1600);

        return () => window.clearTimeout(timer);
    }, [copied]);

    const handleCopy = async () => {
        const ok = await copyText(value);
        if (ok) {
            setCopied(true);
        }
    };

    return (
        <div className={cn('flex items-start justify-between gap-2', className)}>
            <div className="min-w-0 flex-1">
                <p className="text-muted-foreground text-xs">{label}</p>
                <p className="break-all text-sm font-medium">{value}</p>
            </div>
            {copyable && (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-8 shrink-0"
                    onClick={handleCopy}
                    aria-label={copied ? `${label} copied` : `Copy ${label}`}
                    title={copied ? 'Copied' : `Copy ${label}`}
                >
                    {copied ? <Check className="size-4 text-emerald-600" /> : <Copy className="size-4" />}
                </Button>
            )}
        </div>
    );
}
