<div class="space-y-6">
    <div><flux:button variant="ghost" :href="route('admin.customers.index')" wire:navigate>Back to customers</flux:button>
    <flux:heading size="xl">{{ $customer->name }}</flux:heading><flux:text>{{ $customer->email }}</flux:text></div>
    <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700 space-y-4">
        <flux:heading size="lg">Order history</flux:heading>
        @forelse($this->orders as $order)
            <div class="flex items-center justify-between border-b border-zinc-200 py-3 dark:border-zinc-700">
                <div><a class="font-medium" wire:navigate href="{{ route('admin.orders.show', $order) }}">{{ $order->reference }}</a><flux:text>{{ $order->event->title }}</flux:text></div>
                <div>{{ $order->currency }} {{ number_format($order->total / 100, 2) }} <flux:badge>{{ $order->payment_status }}</flux:badge></div>
            </div>
        @empty<flux:text>No orders yet.</flux:text>@endforelse
    </div>

    @can('delete-ticketing-records')
        <div class="rounded-xl border border-red-200 p-6 space-y-3 dark:border-red-900">
            <flux:heading size="lg">Delete customer</flux:heading>

            @if ($this->orders->isEmpty())
                <flux:text>
                    Permanently remove this Laravel customer record.
                </flux:text>

                <flux:button
                    variant="danger"
                    icon="trash"
                    wire:click="deleteRecord"
                    wire:confirm="Permanently delete this customer?"
                >
                    Delete customer
                </flux:button>
            @else
                <flux:text>
                    This customer has associated orders.
                    Remove those orders before deleting the customer.
                </flux:text>

                <flux:button variant="danger" disabled>
                    Delete customer
                </flux:button>
            @endif

            @error('delete')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endcan

</div>
