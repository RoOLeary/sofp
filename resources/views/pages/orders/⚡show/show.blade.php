<div class="space-y-6">
    <div><flux:button variant="ghost" :href="route('admin.orders.index')" wire:navigate>Back to orders</flux:button>
        <flux:heading size="xl">{{ $order->reference }}</flux:heading><flux:text>{{ $order->event->title }}</flux:text></div>
    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700"><flux:text>Customer</flux:text><div class="font-semibold">{{ $order->buyer_name }}</div><flux:text>{{ $order->buyer_email }}</flux:text></div>
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700"><flux:text>Order total</flux:text><div class="text-xl font-semibold">{{ $order->currency }} {{ number_format($order->total / 100, 2) }}</div></div>
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700"><flux:text>Payment</flux:text><flux:badge :color="$order->payment_status === 'simulated' ? 'amber' : 'zinc'">{{ str_replace('_',' ',$order->payment_status) }}</flux:badge><flux:text>{{ $order->status }}</flux:text></div>
    </div>
    <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700 space-y-4">
        <flux:heading size="lg">Order items and issued tickets</flux:heading>
        @foreach($order->items as $item)
            <div class="space-y-3">
                <div class="flex justify-between font-semibold"><span>{{ $item->ticket_name }} × {{ $item->quantity }}</span><span>{{ $order->currency }} {{ number_format($item->total / 100, 2) }}</span></div>
                @foreach($item->tickets as $ticket)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        <div><a class="font-medium" wire:navigate href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->reference }}</a><flux:text>{{ $ticket->attendee_name }}</flux:text></div>
                        <flux:badge>{{ $ticket->status }}</flux:badge>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    @if ($order->source === 'manual_demo')
        <flux:text>Demo order. No real payment has been processed.</flux:text>
    @endif

    @can('delete-ticketing-records')
        @php
            $impact = app(\App\Services\Ticketing\RecordDeletionService::class)
                ->preview($order);
        @endphp

        <div class="rounded-xl border border-red-200 p-6 space-y-3 dark:border-red-900">
            <flux:heading size="lg">Delete order</flux:heading>

            <flux:text>
                Permanently remove this order and its associated records.
            </flux:text>

            <flux:text>
                Order items: {{ $impact['items'] }} ·
                Tickets: {{ $impact['tickets'] }} ·
                Check-ins: {{ $impact['check_ins'] }}
            </flux:text>

            <flux:button
                variant="danger"
                icon="trash"
                wire:click="deleteRecord"
                wire:confirm="Permanently delete this order, its tickets and check-ins? This cannot be undone."
            >
                Delete order
            </flux:button>

            @error('delete')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endcan

</div>
