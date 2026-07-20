import { Button } from '@/components/ui/button';
import { LoaderCircle } from 'lucide-react';
import type { ComponentProps } from 'react';

type PortalSubmitButtonProps = ComponentProps<typeof Button> & {
    processing?: boolean;
    idleLabel: string;
    processingLabel?: string;
};

export function PortalSubmitButton({
    processing = false,
    idleLabel,
    processingLabel = 'Please wait…',
    disabled,
    children,
    ...props
}: PortalSubmitButtonProps) {
    return (
        <Button type="submit" disabled={disabled || processing} {...props}>
            {processing ? (
                <>
                    <LoaderCircle className="size-4 animate-spin" />
                    {processingLabel}
                </>
            ) : (
                (children ?? idleLabel)
            )}
        </Button>
    );
}
