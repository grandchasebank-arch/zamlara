<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Quick actions
        </x-slot>

        <x-slot name="description">
            Jump to the queues you use most — GrandBank-style ops home.
        </x-slot>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->getActions() as $action)
                <a
                    href="{{ $action['url'] }}"
                    class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-size-md fi-btn-color-gray fi-btn-outline px-3 py-3 text-start hover:bg-gray-50 dark:hover:bg-white/5"
                >
                    <span class="block text-sm text-gray-950 dark:text-white">
                        {{ $action['label'] }}
                    </span>
                    <span class="mt-1 block text-xs font-normal text-gray-500 dark:text-gray-400">
                        {{ $action['description'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
