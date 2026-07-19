async function captureElement(element: HTMLElement): Promise<HTMLCanvasElement> {
    // html2canvas-pro: fork with oklch()/color-mix() support (Tailwind v4 colors)
    const { default: html2canvas } = await import('html2canvas-pro');

    return html2canvas(element, {
        scale: 2,
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false,
    });
}

function downloadBlob(blob: Blob, filename: string) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.click();
    URL.revokeObjectURL(url);
}

/** Capture a DOM node as a PNG download. */
export async function downloadElementAsPng(element: HTMLElement, filename: string) {
    const canvas = await captureElement(element);

    await new Promise<void>((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (!blob) {
                reject(new Error('Could not create image'));
                return;
            }

            downloadBlob(blob, filename.endsWith('.png') ? filename : `${filename}.png`);
            resolve();
        }, 'image/png');
    });
}

// PDF export moved server-side: GET /deposits/{deposit}/receipt (dompdf).
