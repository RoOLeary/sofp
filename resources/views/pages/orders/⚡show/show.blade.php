<div class="space-y-6">
    <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.orders.index')" wire:navigate>{{ __('Back to orders') }}</flux:button>

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
            <div class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-[#e85b3f]/10 text-[#e85b3f]">
                <flux:icon.shopping-bag class="size-7" />
            </div>
            <div class="min-w-0">
                <flux:heading size="xl" class="break-words">{{ $order->reference }}</flux:heading>
                <flux:text>{{ $order->event->title }}</flux:text>
            </div>
        </div>
        <flux:badge :color="$order->status === 'confirmed' ? 'green' : 'zinc'">{{ __(ucfirst(str_replace('_', ' ', $order->status))) }}</flux:badge>
    </header>

    @if ($order->source === 'manual_demo')
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
            Demo order. No real payment has been processed.
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 p-5">
            <flux:text size="sm">{{ __('Customer') }}</flux:text>
            <div class="mt-3 flex items-center gap-3">
                <flux:avatar :name="$order->buyer_name" />
                <div class="min-w-0">
                    <div class="font-semibold break-words">{{ $order->buyer_name }}</div>
                    <flux:text size="sm" class="break-all">{{ $order->buyer_email }}</flux:text>
                </div>
            </div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 p-5">
            <flux:text size="sm">{{ __('Order total') }}</flux:text>
            <div class="mt-3 text-3xl font-semibold tabular-nums">{{ $order->currency }} {{ number_format($order->total / 100, 2) }}</div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 p-5">
            <flux:text size="sm">{{ __('Payment status') }}</flux:text>
            <div class="mt-3">
                <flux:badge :color="match ($order->payment_status) {
                                    'simulated' => 'amber',
                                    'paid' => 'green',
                                    'failed' => 'red',
                                    default => 'zinc',
                                }">{{ __(ucfirst(str_replace('_', ' ', $order->payment_status))) }}</flux:badge>
            </div>
        </div>
    </div>

    <section class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 overflow-hidden">
        <div class="border-b border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg">{{ __('Order items and issued tickets') }}</flux:heading>
        </div>
        <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach($order->items as $item)
                <div class="space-y-3 p-5">
                    <div class="flex flex-wrap justify-between gap-2 font-semibold">
                        <span>{{ $item->ticket_name }} × {{ $item->quantity }}</span>
                        <span class="tabular-nums">{{ $order->currency }} {{ number_format($item->total / 100, 2) }}</span>
                    </div>
                    @foreach($item->tickets as $ticket)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                            <div class="flex min-w-0 items-center gap-3">
                                <flux:icon.ticket class="size-5 shrink-0 text-[#e85b3f]" />
                                <div class="min-w-0"><a class="font-medium hover:underline break-all" wire:navigate href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->reference }}</a><flux:text size="sm">{{ $ticket->attendee_name }}</flux:text></div>
                            </div>
                            <flux:badge :color="match ($ticket->status) { 'valid' => 'green', 'redeemed' => 'blue', 'cancelled' => 'red', default => 'zinc' }">{{ __(ucfirst($ticket->status)) }}</flux:badge>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    @can('delete-ticketing-records')
        @php
            $impact = app(\App\Services\Ticketing\RecordDeletionService::class)
                ->preview($order);
        @endphp

        <div class="rounded-xl border border-red-200 p-6 space-y-3 dark:border-red-900">
            <flux:heading size="lg">{{ __('Delete order') }}</flux:heading>

            <flux:text>
                {{ __('Permanently remove this order and its associated records.') }}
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
                wire:confirm="{{ __('Permanently delete this order, its tickets and check-ins? This cannot be undone.') }}"
            >
                {{ __('Delete order') }}
            </flux:button>

            @error('delete')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endcan

</div>
