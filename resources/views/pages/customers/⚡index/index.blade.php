<div class="space-y-6">
    <div><flux:heading size="xl">Customers</flux:heading><flux:text>Purchasers and their order history.</flux:text></div>
    @if($notice)<div class="rounded-lg bg-green-50 p-4 text-green-700">{{ $notice }}</div>@endif
    <form wire:submit="save" class="max-w-3xl space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <flux:heading size="lg">{{ $editingId ? 'Edit customer' : 'Create customer' }}</flux:heading>
        <div class="grid gap-4 md:grid-cols-2">
            <flux:input label="Name" wire:model="name" />
            <flux:input label="Email" type="email" wire:model="email" />
        </div>
        <div class="flex justify-end gap-2">
            @if($editingId)<flux:button type="button" wire:click="resetForm">Cancel</flux:button>@endif
            <flux:button variant="primary" type="submit">Save customer</flux:button>
        </div>
    </form>
    <div class="max-w-sm"><flux:input placeholder="Search customers" icon="magnifying-glass" wire:model.live.debounce.300ms="search" /></div>
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800"><tr><th class="p-4">Name</th><th class="p-4">Email</th><th class="p-4">Orders</th><th class="p-4"></th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($this->customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}">
                        <td class="p-4 font-medium"><a wire:navigate href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a></td>
                        <td class="p-4">{{ $customer->email }}</td><td class="p-4">{{ $customer->orders_count }}</td>
                        <td class="p-4 text-right"><flux:button size="sm" variant="ghost" wire:click="edit({{ $customer->id }})">Edit</flux:button></td>
                    </tr>
                @empty<tr><td colspan="4" class="p-8 text-center text-zinc-500">No customers found.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $this->customers->links() }}
</div>
