<x-filament-panels::page>
    @php($metrics = $this->metrics())

    <div class="space-y-6">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Platform overview
            </p>

            <h2 class="mt-1 text-xl font-semibold">
                GapPilot operations
            </h2>

            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                A central view of account activity, organisations,
                projects and administrative operations.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                'Registered users' => $metrics['users'],
                'Organisations' => $metrics['organizations'],
                'Projects' => $metrics['projects'],
                'Administrative events' => $metrics['admin_events'],
            ] as $label => $value)
                <x-filament::section>
                    <div class="space-y-3">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $label }}
                        </p>

                        <p class="text-3xl font-semibold tracking-tight">
                            {{ number_format($value) }}
                        </p>
                    </div>
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section heading="Administration">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Review platform accounts, manage transactional email
                configuration and inspect security-sensitive changes.
            </p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
