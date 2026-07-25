import InputError from '@/components/input-error';
import HeadingSmall from '@/components/heading-small';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

interface CloseAccountRequestProps {
    enabled: boolean;
    pending: boolean;
}

export function CloseAccountRequest({ enabled, pending }: CloseAccountRequestProps) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset, recentlySuccessful, clearErrors } = useForm({
        note: '',
    });

    if (!enabled) {
        return null;
    }

    const isPending = pending || recentlySuccessful;

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post('/settings/account-close-request', {
            preserveScroll: true,
            onSuccess: () => {
                reset('note');
                setOpen(false);
            },
        });
    };

    const handleOpenChange = (next: boolean) => {
        setOpen(next);
        if (!next) {
            clearErrors();
        }
    };

    return (
        <div className="space-y-4">
            <HeadingSmall
                title="Close account"
                description="Request that administrators close your account. This does not delete it immediately."
            />

            {isPending ? (
                <p className="text-muted-foreground text-sm">
                    Your close-account request is with administrators. We’ll follow up after they review it.
                </p>
            ) : (
                <>
                    <Button
                        type="button"
                        variant="outline"
                        className="text-destructive border-destructive/30 hover:bg-destructive/10"
                        onClick={() => setOpen(true)}
                    >
                        Close account
                    </Button>

                    <Sheet open={open} onOpenChange={handleOpenChange}>
                        <SheetContent
                            side="bottom"
                            className="max-h-[90dvh] overflow-y-auto rounded-t-2xl pb-[max(1.5rem,env(safe-area-inset-bottom))] md:mx-auto md:max-w-lg md:rounded-t-xl"
                        >
                            <SheetHeader className="text-left">
                                <SheetTitle>Close account</SheetTitle>
                                <SheetDescription>
                                    Request that administrators close your account. This does not delete it immediately.
                                </SheetDescription>
                            </SheetHeader>

                            <div className="mt-4 space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                                <div className="space-y-0.5 text-red-600 dark:text-red-100">
                                    <p className="font-medium">Warning</p>
                                    <p className="text-sm">
                                        Closing your account is reviewed by administrators and may not be reversible.
                                        Include a clear note so they can help you.
                                    </p>
                                </div>

                                <form onSubmit={submit} className="space-y-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="close-account-note" className="text-red-700 dark:text-red-100">
                                            Note to administrators
                                        </Label>
                                        <Textarea
                                            id="close-account-note"
                                            value={data.note}
                                            onChange={(event) => setData('note', event.target.value)}
                                            placeholder="Tell us why you want to close your account…"
                                            rows={4}
                                            className="bg-background"
                                        />
                                        <InputError message={errors.note ?? errors.portal} />
                                    </div>

                                    <Button type="submit" variant="destructive" disabled={processing} className="w-full">
                                        {processing ? (
                                            <>
                                                <LoaderCircle className="size-4 animate-spin" />
                                                Sending…
                                            </>
                                        ) : (
                                            'Send close request'
                                        )}
                                    </Button>
                                </form>
                            </div>
                        </SheetContent>
                    </Sheet>
                </>
            )}
        </div>
    );
}
