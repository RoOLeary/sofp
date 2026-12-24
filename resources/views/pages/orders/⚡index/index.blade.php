<div class="space-y-6">

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
        <flux:heading size="xl">
            {{ __('Orders') }}
        </flux:heading>

        <flux:text>
            {{ __('Review orders, customers and issued tickets.') }}
        </flux:text>
        </div>
        <a href="#manual-order" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-zinc-200 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
            <flux:icon.plus class="size-4" />
            Create manual order
        </a>
    </div>

    {{-- Orders table --}}

    <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">{{ __('Order history') }}</flux:heading>
            <flux:text size="sm">{{ __(':count on this page', ['count' => number_format($this->orders->count())]) }}</flux:text>
        </div>
        <div class="overflow-x-auto">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-900">

                <tr>
                    <th class="p-4">{{ __('Reference') }}</th>
                    <th class="p-4">{{ __('Customer') }}</th>
                    <th class="p-4">{{ __('Event') }}</th>
                    <th class="p-4">{{ __('Tickets') }}</th>
                    <th class="p-4">{{ __('Total') }}</th>
                    <th class="p-4">{{ __('Payment') }}</th>
                    <th class="p-4 text-right">{{ __('Actions') }}</th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200
                          dark:divide-zinc-700">

                @forelse ($this->orders as $order)

                    <tr
                        wire:key="order-{{ $order->id }}"
                        class="hover:bg-zinc-50
                               dark:hover:bg-zinc-800"
                    >

                        <td class="p-4 font-medium">

                            <a
                                wire:navigate
                                class="hover:underline"
                                href="{{ route('admin.orders.show', $order) }}"
                            >
                                {{ $order->reference }}
                            </a>
                            <flux:text size="sm">{{ __(ucfirst(str_replace('_', ' ', $order->status))) }}</flux:text>

                        </td>

                        <td class="p-4">
                            <div class="font-medium">{{ $order->buyer_name }}</div>
                            <flux:text size="sm">{{ $order->buyer_email }}</flux:text>
                        </td>

                        <td class="p-4">
                            {{ $order->event->title }}
                        </td>

                        <td class="p-4">
                            {{ $order->tickets_count }}
                        </td>

                        <td class="whitespace-nowrap p-4 font-medium">

                            {{ $order->currency }}
                            {{ number_format($order->total / 100, 2) }}

                        </td>

                        <td class="p-4">

                            <flux:badge
                                :color="match ($order->payment_status) {
                                    'simulated' => 'amber',
                                    'paid' => 'green',
                                    'failed' => 'red',
                                    default => 'zinc',
                                }"
                            >

                                {{ __(ucfirst(str_replace('_', ' ', $order->payment_status))) }}

                            </flux:badge>

                        </td>
                        <td class="p-4 text-right">
                            <flux:button size="sm" icon="chevron-right" :href="route('admin.orders.show', $order)" wire:navigate>{{ __('View') }}</flux:button>
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7"
                            class="p-8 text-center text-zinc-500">

                            <flux:icon.shopping-bag class="mx-auto mb-2 size-8 text-zinc-400" />
                            No orders yet.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

        </div>
        <div class="border-t border-zinc-200 p-4 dark:border-zinc-700">
            {{ $this->orders->links() }}
        </div>
    </section>

    {{-- Manual order creation --}}

    <form
        wire:submit="save"
        id="manual-order"
        class="scroll-mt-6 space-y-5 p-6 rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
    >

        <flux:heading size="lg">
            {{ __('Create manual order') }}
        </flux:heading>
        <flux:text size="sm">{{ __('Manual registrations. Simulated payments do not collect money.') }}</flux:text>

        <div class="grid gap-4 lg:grid-cols-2">
        {{-- Customer --}}

        <flux:select
            :label="__('Customer')"
            wire:model="customerId"
        >

            <flux:select.option value="">
                {{ __('Select a customer') }}
            </flux:select.option>

            @foreach ($this->customers as $customer)

                <flux:select.option value="{{ $customer->id }}">
                    {{ $customer->name }} · {{ $customer->email }}
                </flux:select.option>

            @endforeach

        </flux:select>

        {{-- Event --}}

        <flux:select
            :label="__('Event')"
            wire:model.live="eventId"
        >

            <flux:select.option value="">
                {{ __('Select an event') }}
            </flux:select.option>

            @foreach ($this->events as $event)

                <flux:select.option value="{{ $event->id }}">
                    {{ $event->selectionLabel() }}
                </flux:select.option>

            @endforeach

        </flux:select>

        {{-- Ticket type --}}

        <flux:select
            :label="__('Ticket type')"
            wire:model.live="ticketTypeId"
            wire:key="types-{{ $eventId }}"
        >

            <flux:select.option value="">
                {{ __('Select ticket type') }}
            </flux:select.option>

            @foreach ($this->types as $type)

                <flux:select.option value="{{ $type->id }}">

                    {{ $type->name }}
                    —
                    {{ $type->currency }}
                    {{ number_format($type->price / 100, 2) }}

                </flux:select.option>

            @endforeach

        </flux:select>

        <flux:input
            :label="__('Quantity')"
            type="number"
            min="1"
            max="100"
            wire:model.live.debounce.300ms="quantity"
        />

        </div>

        {{-- Estimated order value --}}

        @if ($this->selectedType)

            <div class="rounded-xl bg-zinc-100 p-5
                        dark:bg-zinc-800">

                <flux:text>
                    {{ __('Estimated total') }}
                </flux:text>

                <div class="mt-2 text-3xl font-semibold">

                    {{ $this->selectedType->currency }}

                    {{ number_format(
                        $this->selectedType->price
                        * max(0, min(100, (int) $quantity))
                        / 100,
                        2
                    ) }}

                </div>

            </div>

            @if ($this->selectedType->price > 0)

                <flux:field variant="inline">

                    <flux:checkbox wire:model="simulatePayment" />

                    <flux:label>
                        Simulate payment (no money collected)
                    </flux:label>

                    <flux:error name="simulatePayment" />

                </flux:field>

            @endif

        @endif

        @error('order')

            <div class="rounded-lg bg-red-50 p-4 text-sm
                        text-red-700 dark:bg-red-950
                        dark:text-red-300">

                {{ $message }}

            </div>

        @enderror

        <flux:button
            variant="primary"
            type="submit"
            wire:loading.attr="disabled"
            wire:target="save"
        >
            {{ __('Create order and issue tickets') }}
        </flux:button>

    </form>

</div>
