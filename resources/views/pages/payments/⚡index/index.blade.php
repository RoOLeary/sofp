<div class="space-y-6" wire:poll.10s>

    {{-- Page Header --}}

    <div class="ple-page-header">

        <div>
            <flux:heading size="xl">Payments</flux:heading>

            <flux:text>
                Transaction overview and payment activity.
            </flux:text>
        </div>

        <flux:badge color="amber">
            Test mode
        </flux:badge>

    </div>

    {{-- Statistics --}}

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="ple-stat">

            <div class="ple-stat-label">
                Simulated payments (EUR)
            </div>

            <div class="ple-stat-value mt-3">
                {{ $this->summary['transactions'] }}
            </div>

        </div>

        <div class="ple-stat">

            <div class="ple-stat-label">
                Simulated volume
            </div>

            <div class="ple-stat-value mt-3">
                €{{ number_format($this->summary['volume'] / 100, 2) }}
            </div>

        </div>

        <div class="ple-stat">

            <div class="ple-stat-label">
                Actual revenue
            </div>

            <div class="ple-stat-value mt-3">
                —
            </div>

        </div>

        <div class="ple-stat">

            <div class="ple-stat-label">
                Refunds
            </div>

            <div class="ple-stat-value mt-3">
                —
            </div>

        </div>

    </div>

    {{-- Gateway Status --}}

    <div class="ple-panel">

        <div class="flex items-start gap-4">

            <flux:icon.credit-card
                class="size-6 text-zinc-400"
            />

            <div class="space-y-1">

                <flux:heading>
                    Payment gateway not connected
                </flux:heading>

                <flux:text>
                    The transactions listed below are simulated.
                    No funds have been collected.
                </flux:text>

            </div>

        </div>

    </div>

    {{-- Transaction List Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <flux:heading size="lg">
            Transactions
        </flux:heading>

        <div class="w-full sm:w-80">

            <flux:input
                icon="magnifying-glass"
                placeholder="Search transactions..."
                wire:model.live.debounce.300ms="search"
            />

        </div>

    </div>

    {{-- Transactions Table --}}

    <div class="ple-table">

        <table class="w-full text-left text-sm">

            <thead>

                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Event</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Provider</th>
                    <th>Status</th>
                    <th></th>
                </tr>

            </thead>

            <tbody>

                @forelse ($this->payments as $payment)

                    <tr wire:key="payment-{{ $payment->id }}">

                        <td class="font-medium">

                            <a
                                href="{{ route('admin.orders.show', $payment) }}"
                                wire:navigate
                            >
                                {{ $payment->reference }}
                            </a>

                        </td>

                        <td>
                            {{ $payment->buyer_name }}
                        </td>

                        <td>
                            {{ $payment->event->title }}
                        </td>

                        <td>
                            {{ $payment->created_at->format('d M Y, H:i') }}
                        </td>

                        <td class="font-semibold tabular-nums">

                            {{ $payment->currency }}

                            {{ number_format($payment->total / 100, 2) }}

                        </td>

                        <td>

                            <flux:badge color="zinc">
                                Demo
                            </flux:badge>

                        </td>

                        <td>

                            <flux:badge color="amber">
                                Simulated
                            </flux:badge>

                        </td>

                        <td class="text-right">

                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="arrow-up-right"
                                :href="route('admin.orders.show', $payment)"
                                wire:navigate
                            >
                                View
                            </flux:button>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="8"
                            class="p-12 text-center text-zinc-500">

                            No simulated payments found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->payments->links() }}

</div>