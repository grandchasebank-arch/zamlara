import { PortalIcon } from '@/components/portal/portal-icon';
import { UploadProgressBar } from '@/components/portal/upload-progress-bar';
import { cn } from '@/lib/utils';
import { useId, useRef, type ChangeEvent, type DragEvent } from 'react';

interface ProofUploadFieldProps {
    id?: string;
    accept: string;
    file: File | null;
    error?: string;
    onChange: (file: File | null) => void;
    disabled?: boolean;
    /** 0–100 while the file is uploading via Inertia FormData. */
    uploadProgress?: number | null;
}

export function ProofUploadField({
    id,
    accept,
    file,
    error,
    onChange,
    disabled,
    uploadProgress,
}: ProofUploadFieldProps) {
    const inputRef = useRef<HTMLInputElement>(null);
    const generatedId = useId();
    const fieldId = id ?? generatedId;

    const pickFile = (next: File | null | undefined) => {
        onChange(next ?? null);
    };

    const onInputChange = (event: ChangeEvent<HTMLInputElement>) => {
        pickFile(event.target.files?.[0] ?? null);
    };

    const onDrop = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        if (disabled) {
            return;
        }
        pickFile(event.dataTransfer.files?.[0] ?? null);
    };

    return (
        <div className="grid gap-2">
            <p className="text-sm font-medium">Upload proof</p>
            <label
                htmlFor={fieldId}
                onDragOver={(event) => event.preventDefault()}
                onDrop={onDrop}
                className={cn(
                    'flex cursor-pointer flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed px-4 py-8 text-center transition-colors',
                    error
                        ? 'border-destructive/70 bg-destructive/5'
                        : 'border-muted-foreground/35 bg-muted/20 hover:border-primary/60 hover:bg-primary/5',
                    disabled && 'pointer-events-none opacity-60',
                )}
            >
                <span className="bg-background text-muted-foreground flex size-14 items-center justify-center rounded-full border shadow-sm">
                    <PortalIcon icon={file ? 'lucide:circle-check' : 'lucide:upload'} size={28} className="text-muted-foreground" />
                </span>
                <span className="space-y-1">
                    <span className="block text-sm font-medium">
                        {file ? file.name : 'Drop proof here or click to browse'}
                    </span>
                    <span className="text-muted-foreground block text-xs">PDF or image (JPEG, PNG, WebP) · max 10MB</span>
                </span>
                <input
                    ref={inputRef}
                    id={fieldId}
                    type="file"
                    accept={accept}
                    className="sr-only"
                    disabled={disabled}
                    onChange={onInputChange}
                />
            </label>
            <UploadProgressBar percentage={uploadProgress} label="Uploading proof…" />
            {error && <p className="text-destructive text-sm font-medium">{error}</p>}
        </div>
    );
}
