<div class="space-y-6">
    <div><flux:heading size="xl">{{ __('Issued Tickets') }}</flux:heading><flux:text>{{ __('Individual admission credentials issued against orders.') }}</flux:text></div>
    <div class="max-w-sm"><flux:input icon="magnifying-glass" :placeholder="__('Search reference or attendee')" wire:model.live.debounce.300ms="search" /></div>
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800"><tr><th class="p-4">{{ __('Ticket') }}</th><th class="p-4">{{ __('Attendee') }}</th><th class="p-4">{{ __('Event') }}</th><th class="p-4">{{ __('Type') }}</th><th class="p-4">{{ __('Status') }}</th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($this->tickets as $ticket)
                    <tr wire:key="ticket-{{ $ticket->id }}">
                        <td class="p-4 font-medium"><a wire:navigate href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->reference }}</a></td>
                        <td class="p-4">{{ $ticket->attendee_name }}</td><td class="p-4">{{ $ticket->orderItem->order->event->title }}</td>
                        <td class="p-4">{{ $ticket->orderItem->ticket_name }}</td><td class="p-4"><flux:badge>{{ __(ucfirst($ticket->status)) }}</flux:badge></td>
                    </tr>
                @empty<tr><td colspan="5" class="p-8 text-center text-zinc-500">No issued tickets yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $this->tickets->links() }}
</div>
