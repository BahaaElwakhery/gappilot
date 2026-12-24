<x-filament-panels::page>
    <div class="space-y-6">

        <x-filament::section>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <h2 class="text-xl font-semibold tracking-tight">
                        Transactional email
                    </h2>

                    <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                        Configure the provider used for account verification,
                        password recovery and future platform notifications.
                    </p>
                </div>

                <x-filament::badge color="warning">
                    Delivery disabled
                </x-filament::badge>
            </div>
        </x-filament::section>

        <div class="grid gap-6 xl:grid-cols-3">

            <div class="xl:col-span-2">
                <form wire:submit="save" class="space-y-6">

                    {{ $this->form }}

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Saving does not activate email delivery.
                        </p>

                        <x-filament::button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="save"
                        >
                            Save configuration
                        </x-filament::button>
                    </div>

                </form>
            </div>

            <div class="space-y-6">

                <x-filament::section heading="Security">
                    <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400">

                        <p>
                            SMTP credentials are encrypted at rest
                            and never returned by the settings API.
                        </p>

                        @if ($hasSavedCredentials)
                            <x-filament::badge color="success">
                                Credentials stored
                            </x-filament::badge>
                        @else
                            <x-filament::badge color="gray">
                                Credentials not configured
                            </x-filament::badge>
                        @endif

                        <p>
                            Provider changes require new credentials.
                            Administrative changes are audited.
                        </p>

                    </div>
                </x-filament::section>

                <x-filament::section heading="Provider support">
                    <div class="space-y-3 text-sm">

                        <div class="flex justify-between gap-3">
                            <span>Zoho Mail</span>
                            <x-filament::badge color="success">SMTP</x-filament::badge>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span>SMTP2GO</span>
                            <x-filament::badge color="success">SMTP</x-filament::badge>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span>Custom SMTP</span>
                            <x-filament::badge color="success">SMTP</x-filament::badge>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span>Gmail</span>
                            <x-filament::badge color="gray">OAuth pending</x-filament::badge>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span>Outlook / Hotmail</span>
                            <x-filament::badge color="gray">OAuth pending</x-filament::badge>
                        </div>

                    </div>
                </x-filament::section>

            </div>

        </div>
    </div>
</x-filament-panels::page>
