<div class="space-y-3">
    @if ($deposit->isImageProof())
        <img
            src="{{ $url }}"
            alt="Deposit proof"
            class="max-h-[70vh] w-full rounded-lg object-contain"
        />
    @else
        <iframe
            src="{{ $url }}"
            title="Deposit proof"
            class="h-[70vh] w-full rounded-lg border"
        ></iframe>
    @endif

    <p class="text-sm text-gray-500 dark:text-gray-400">
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="underline">
            Open in new tab
        </a>
    </p>
</div>
