<div class="space-y-6">
    <div><flux:heading size="xl">Orders</flux:heading><flux:text>Local manual registrations and simulated purchases.</flux:text></div>
    <form wire:submit="save" class="max-w-3xl space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <flux:heading size="lg">Create manual order</flux:heading>
        <flux:select label="Customer" wire:model="customerId">
            <flux:select.option value="">Select a customer</flux:select.option>
            @foreach($this->customers as $customer)<flux:select.option value="{{ $customer->id }}">{{ $customer->name }} · {{ $customer->email }}</flux:select.option>@endforeach
        </flux:select>
        <flux:select label="Event" wire:model.live="eventId">
            <flux:select.option value="">Select an event</flux:select.option>
            @foreach($this->events as $event)<flux:select.option value="{{ $event->id }}">{{ $event->title }}</flux:select.option>@endforeach
        </flux:select>
        <flux:select label="Ticket type" wire:model.live="ticketTypeId" wire:key="types-{{ $eventId }}">
            <flux:select.option value="">Select ticket type</flux:select.option>
            @foreach($this->types as $type)<flux:select.option value="{{ $type->id }}">{{ $type->name }} — {{ $type->currency }} {{ number_format($type->price / 100, 2) }}</flux:select.option>@endforeach
        </flux:select>
        <flux:input label="Quantity" type="number" min="1" max="100" wire:model.live.debounce.300ms="quantity" />
        @if($this->selectedType)
            <div class="rounded-lg bg-zinc-100 p-4 dark:bg-zinc-800">
                <flux:text>Estimated total</flux:text>
                <div class="text-xl font-semibold">{{ $this->selectedType->currency }} {{ number_format($this->selectedType->price * max(0, min(100, (int) $quantity)) / 100, 2) }}</div>
            </div>
            @if($this->selectedType->price > 0)
                <flux:field variant="inline">
                    <flux:checkbox wire:model="simulatePayment" />
                    <flux:label>Simulate payment (no money collected)</flux:label>
                    <flux:error name="simulatePayment" />
                </flux:field>
            @endif
        @endif
        @error('order')<div class="text-red-600">{{ $message }}</div>@enderror
        <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save">Create order and issue tickets</flux:button>
    </form>
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800"><tr><th class="p-4">Reference</th><th class="p-4">Customer</th><th class="p-4">Event</th><th class="p-4">Tickets</th><th class="p-4">Total</th><th class="p-4">Payment</th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($this->orders as $order)
                    <tr wire:key="order-{{ $order->id }}">
                        <td class="p-4 font-medium"><a wire:navigate href="{{ route('admin.orders.show', $order) }}">{{ $order->reference }}</a></td>
                        <td class="p-4">{{ $order->buyer_name }}</td><td class="p-4">{{ $order->event->title }}</td>
                        <td class="p-4">{{ $order->tickets_count }}</td><td class="p-4">{{ $order->currency }} {{ number_format($order->total / 100, 2) }}</td>
                        <td class="p-4"><flux:badge :color="$order->payment_status === 'simulated' ? 'amber' : 'zinc'">{{ str_replace('_', ' ', $order->payment_status) }}</flux:badge></td>
                    </tr>
                @empty<tr><td colspan="6" class="p-8 text-center text-zinc-500">No orders yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $this->orders->links() }}
</div>
