<div class="space-y-6">
    <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.customers.index')" wire:navigate>{{ __('Back to customers') }}</flux:button>
    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 flex flex-wrap items-center justify-between gap-4 p-6">
        <div class="flex min-w-0 items-center gap-4">
            <flux:avatar :name="$customer->name" size="lg" />
            <div class="min-w-0">
                <flux:heading size="xl" class="break-words">{{ $customer->name }}</flux:heading>
                <flux:text class="break-all">{{ $customer->email }}</flux:text>
            </div>
        </div>
        <div>
            <flux:text size="sm">{{ __('Orders') }}</flux:text>
            <div class="text-2xl font-semibold tabular-nums">{{ $this->orders->count() }}</div>
        </div>
    </div>

    <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg">{{ __('Order history') }}</flux:heading>
        </div>
        <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse($this->orders as $order)
                <a class="flex flex-wrap items-center justify-between gap-4 p-4 transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/60" wire:navigate href="{{ route('admin.orders.show', $order) }}">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#e85b3f]/10 text-[#e85b3f]">
                            <flux:icon.shopping-bag class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold break-all">{{ $order->reference }}</div>
                            <flux:text size="sm">{{ $order->event->title }}</flux:text>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="font-semibold tabular-nums">{{ $order->currency }} {{ number_format($order->total / 100, 2) }}</span>
                        <flux:badge :color="match ($order->payment_status) {
                                    'simulated' => 'amber',
                                    'paid' => 'green',
                                    'failed' => 'red',
                                    default => 'zinc',
                                }">{{ __(ucfirst(str_replace('_', ' ', $order->payment_status))) }}</flux:badge>
                        <flux:icon.chevron-right class="size-4 text-zinc-400" />
                    </div>
                </a>
            @empty
                <div class="p-10 text-center">
                    <flux:icon.shopping-bag class="mx-auto mb-3 size-8 text-zinc-400" />
                    <flux:text>{{ __('No orders yet.') }}</flux:text>
                </div>
            @endforelse
        </div>
    </section>

    @can('delete-ticketing-records')
        <div class="rounded-xl border border-red-200 p-6 space-y-3 dark:border-red-900">
            <flux:heading size="lg">{{ __('Delete customer') }}</flux:heading>

            @if ($this->orders->isEmpty())
                <flux:text>
                    {{ __('Permanently remove this customer record.') }}
                </flux:text>

                <flux:button
                    variant="danger"
                    icon="trash"
                    wire:click="deleteRecord"
                    wire:confirm="{{ __('Permanently delete this customer?') }}"
                >
                    {{ __('Delete customer') }}
                </flux:button>
            @else
                <flux:text>
                    {{ __('This customer has associated orders. Remove those orders before deleting the customer.') }}
                </flux:text>

                <flux:button variant="danger" disabled>
                    {{ __('Delete customer') }}
                </flux:button>
            @endif

            @error('delete')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endcan

</div>
