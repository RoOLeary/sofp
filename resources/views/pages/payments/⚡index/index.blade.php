<div class="space-y-6" wire:poll.10s>

    {{-- Page Header --}}

    <div class="ple-page-header">

        <div>
            <flux:heading size="xl">{{ __('Payments') }}</flux:heading>

            <flux:text>
                {{ __('Transaction overview and payment activity.') }}
            </flux:text>
        </div>

        <flux:badge color="amber">
            {{ __('Test mode') }}
        </flux:badge>

    </div>

    {{-- Statistics --}}

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

            <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                {{ __('Simulated payments (EUR)') }}
            </div>

            <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">
                {{ \App\Support\LocalisedFormat::number($this->summary['transactions']) }}
            </div>

        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

            <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                {{ __('Simulated volume') }}
            </div>

            <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">
                {{ \App\Support\LocalisedFormat::money($this->summary['volume'], 'EUR') }}
            </div>

        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

            <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                {{ __('Actual revenue') }}
            </div>

            <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">
                —
            </div>

        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

            <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                {{ __('Refunds') }}
            </div>

            <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">
                —
            </div>

        </div>

    </div>

    {{-- Gateway Status --}}

    <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

        <div class="flex items-start gap-4">

            <flux:icon.credit-card
                class="size-6 text-zinc-400"
            />

            <div class="space-y-1">

                <flux:heading>
                    {{ __('Payment gateway not connected') }}
                </flux:heading>

                <flux:text>
                    {{ __('The transactions listed below are simulated. No funds have been collected.') }}
                </flux:text>

            </div>

        </div>

    </div>

    {{-- Transaction List Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <flux:heading size="lg">
            {{ __('Transactions') }}
        </flux:heading>

        <div class="w-full sm:w-80">

            <flux:input
                icon="magnifying-glass"
                :placeholder="__('Search transactions...')"
                wire:model.live.debounce.300ms="search"
            />

        </div>

    </div>

    {{-- Transactions Table --}}

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">

                <tr>
                    <th class="p-4">{{ __('Order') }}</th>
                    <th class="p-4">{{ __('Customer') }}</th>
                    <th class="p-4">{{ __('Event') }}</th>
                    <th class="p-4">{{ __('Date') }}</th>
                    <th class="p-4">{{ __('Amount') }}</th>
                    <th class="p-4">{{ __('Provider') }}</th>
                    <th class="p-4">{{ __('Status') }}</th>
                    <th class="p-4"></th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->payments as $payment)

                    <tr wire:key="payment-{{ $payment->id }}">

                        <td class="p-4 font-medium">

                            <a
                                href="{{ route('admin.orders.show', $payment) }}"
                                wire:navigate
                            >
                                {{ $payment->reference }}
                            </a>

                        </td>

                        <td class="p-4">
                            {{ $payment->buyer_name }}
                        </td>

                        <td class="p-4">
                            {{ $payment->event->title }}
                        </td>

                        <td class="p-4">
                            {{ $payment->created_at->copy()->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                        </td>

                        <td class="p-4 font-semibold tabular-nums">

                            {{ \App\Support\LocalisedFormat::money($payment->total, $payment->currency) }}

                        </td>

                        <td class="p-4">

                            <flux:badge color="zinc">
                                {{ __('Demo') }}
                            </flux:badge>

                        </td>

                        <td class="p-4">

                            <flux:badge color="amber">
                                {{ __('Simulated') }}
                            </flux:badge>

                        </td>

                        <td class="p-4 text-right">

                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="arrow-up-right"
                                :href="route('admin.orders.show', $payment)"
                                wire:navigate
                            >
                                {{ __('View') }}
                            </flux:button>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="8"
                            class="p-12 text-center text-zinc-500 dark:text-zinc-400">

                            {{ __('No simulated payments found.') }}

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->payments->links() }}

</div>