<div class="space-y-5 rounded-xl border border-zinc-200
            p-6 dark:border-zinc-700">

    <div class="flex flex-wrap items-center justify-between gap-3">

        <div>
            <flux:heading size="lg">
                Ticket Types
            </flux:heading>

            <flux:text size="sm">
                Manage ticket inventory for this event.
            </flux:text>
        </div>

        <flux:button
            size="sm"
            icon="ticket"
            :href="route('admin.ticket-types.index')"
            wire:navigate
        >
            Manage ticket types
        </flux:button>

    </div>

    @if ($notice)
        <div class="rounded-lg bg-green-50 p-3 text-sm
                    text-green-700 dark:bg-green-950 dark:text-green-300">
            {{ $notice }}
        </div>
    @endif

    @error('assignment')
        <flux:text color="red">
            {{ $message }}
        </flux:text>
    @enderror

    {{-- Add existing ticket type --}}

    <form
        wire:submit="attach"
        class="space-y-3 rounded-xl bg-zinc-50
               p-4 dark:bg-zinc-800"
    >

        <flux:heading>
            Add existing ticket type
        </flux:heading>

        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="Search unassigned ticket types..."
        />

        <div class="flex flex-wrap items-end gap-3">

            <div class="min-w-0 flex-1">

                <flux:select wire:model="ticketTypeId">

                    <flux:select.option value="">
                        Select a ticket type
                    </flux:select.option>

                    @foreach ($this->availableTicketTypes as $ticket)

                        <flux:select.option value="{{ $ticket->id }}">

                            {{ $ticket->name }}
                            —
                            {{ $ticket->price === 0
                                ? 'Free'
                                : $ticket->currency . ' ' .
                                  number_format($ticket->price / 100, 2) }}

                        </flux:select.option>

                    @endforeach

                </flux:select>

            </div>

            <flux:button
                variant="primary"
                type="submit"
                icon="plus"
                :disabled="$this->availableTicketTypes->isEmpty()"
            >
                Add ticket type
            </flux:button>

        </div>

        @if ($this->availableTicketTypes->isEmpty())
            <flux:text size="sm">
                No matching unassigned ticket types available.
            </flux:text>
        @endif

    </form>

    {{-- Assigned ticket types --}}

    <div class="divide-y divide-zinc-200 dark:divide-zinc-700">

        @forelse ($this->assignedTicketTypes as $ticket)

            <div
                wire:key="event-ticket-type-{{ $ticket->id }}"
                class="flex flex-wrap items-center gap-4 py-4"
            >

                <div class="flex size-12 shrink-0 items-center
                            justify-center rounded-xl
                            bg-zinc-100 dark:bg-zinc-800">

                    <flux:icon.ticket class="size-6" />

                </div>

                <div class="min-w-0 flex-1">

                    <div class="flex flex-wrap items-center gap-2">

                        <div class="font-semibold">
                            {{ $ticket->name }}
                        </div>

                        <flux:badge
                            size="sm"
                            :color="$ticket->is_active ? 'green' : 'zinc'"
                        >
                            {{ $ticket->is_active ? 'Active' : 'Inactive' }}
                        </flux:badge>

                    </div>

                    <flux:text size="sm">
                        Capacity: {{ $ticket->capacity }}
                        · Max per order: {{ $ticket->max_per_order }}
                    </flux:text>

                    @if ($ticket->order_items_count > 0)

                        <flux:text size="sm">
                            Assignment protected — existing orders
                        </flux:text>

                    @endif

                </div>

                <div class="text-lg font-semibold">

                    {{ $ticket->price === 0
                        ? 'Free'
                        : $ticket->currency . ' ' .
                          number_format($ticket->price / 100, 2) }}

                </div>

                <div class="flex items-center gap-2">

                    <flux:button
                        size="sm"
                        variant="ghost"
                        wire:click="toggleActive({{ $ticket->id }})"
                        wire:confirm="Change this ticket type's availability?"
                    >
                        {{ $ticket->is_active
                            ? 'Deactivate'
                            : 'Activate' }}
                    </flux:button>

                    @if ($ticket->order_items_count === 0)

                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="x-mark"
                            wire:click="detach({{ $ticket->id }})"
                            wire:confirm="Remove this ticket type from the event? The ticket type itself will not be deleted."
                            aria-label="Remove ticket type from event"
                        />

                    @endif

                </div>

            </div>

        @empty

            <div class="py-6 text-center">
                <flux:text>
                    No ticket types assigned to this event.
                </flux:text>
            </div>

        @endforelse

    </div>

</div>