<div class="space-y-6">
    <div><flux:heading size="xl">{{ __('Customers') }}</flux:heading><flux:text>{{ __('Purchasers and their order history.') }}</flux:text></div>
    @if($notice)<div class="rounded-lg bg-green-50 p-4 text-green-700 dark:bg-green-950 dark:text-green-300">{{ $notice }}</div>@endif
    <form wire:submit="save" class="space-y-4 p-5 rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <flux:heading size="lg">{{ $editingId ? __('Edit customer') : __('Create customer') }}</flux:heading>
        <div class="grid gap-4 md:grid-cols-2">
            <flux:input :label="__('Name')" wire:model="name" />
            <flux:input :label="__('Email')" type="email" wire:model="email" />
        </div>
        <div class="flex justify-end gap-2">
            @if($editingId)<flux:button type="button" wire:click="resetForm">{{ __('Cancel') }}</flux:button>@endif
            <flux:button variant="primary" type="submit">{{ __('Save customer') }}</flux:button>
        </div>
    </form>
    <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">{{ __('Customer directory') }}</flux:heading>
            <flux:input class="max-w-sm" :placeholder="__('Search customers...')" icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-900"><tr><th class="p-4">{{ __('Name') }}</th><th class="p-4">{{ __('Email') }}</th><th class="p-4">{{ __('Orders') }}</th><th class="p-4 text-right">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($this->customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}" class="transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <flux:avatar :name="$customer->name" />
                                <a class="font-semibold hover:underline" wire:navigate href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a>
                            </div>
                        </td>
                        <td class="p-4">{{ $customer->email }}</td><td class="p-4"><flux:badge size="sm">{{ $customer->orders_count }}</flux:badge></td>
                        <td class="p-4 text-right"><div class="flex justify-end gap-2">
                                <flux:button size="sm" icon="chevron-right" :href="route('admin.customers.show', $customer)" wire:navigate>{{ __('View') }}</flux:button>
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $customer->id }})">{{ __('Edit') }}</flux:button>
                            </div></td>
                    </tr>
                @empty<tr><td colspan="4" class="p-8 text-center text-zinc-500"><flux:icon.users class="mx-auto mb-2 size-8 text-zinc-400" />No customers found.</td></tr>@endforelse
            </tbody>
        </table>
        </div>
        <div class="border-t border-zinc-200 p-4 dark:border-zinc-700">
            {{ $this->customers->links() }}
        </div>
    </section>
</div>
