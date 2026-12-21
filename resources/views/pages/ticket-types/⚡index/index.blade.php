<div class="space-y-6">

    <div>
        <flux:heading size="xl">Ticket Types</flux:heading>
        <flux:text>
            Configure event admission, pricing and availability.
        </flux:text>
    </div>

    @if ($notice)

        <div class="rounded-lg bg-green-50 p-4 text-sm
                    text-green-700 dark:bg-green-950 dark:text-green-300">
            {{ $notice }}
        </div>

    @endif

    <form
        wire:submit="save"
        class="max-w-3xl space-y-6 rounded-xl border
               border-zinc-200 p-6 dark:border-zinc-700"
    >

        <flux:heading size="lg">
            {{ $editingId ? 'Edit ticket type' : 'Create ticket type' }}
        </flux:heading>

        <flux:select
            label="Event"
            wire:model="eventId"
            :disabled="$editingId !== null"
        >

            <flux:select.option value="">
                Select an event
            </flux:select.option>

            @foreach ($this->events as $event)

                <flux:select.option value="{{ $event->id }}">
                    {{ $event->title }}
                </flux:select.option>

            @endforeach

        </flux:select>

        <flux:input
            label="Ticket name"
            wire:model="name"
            placeholder="General Admission"
        />

        <flux:textarea
            label="Description"
            wire:model="description"
            rows="3"
        />

        <flux:separator />

        <flux:heading size="lg">
            Pricing and inventory
        </flux:heading>

        <div class="grid gap-4 md:grid-cols-2">

            <flux:input
                label="Price (EUR)"
                type="number"
                min="0"
                step="0.01"
                wire:model="price"
            />

            <flux:input
                label="Quantity available"
                type="number"
                min="1"
                wire:model="capacity"
            />

            <flux:input
                label="Maximum tickets per order"
                type="number"
                min="1"
                wire:model="maxPerOrder"
            />

            <flux:input
                label="Currency"
                value="EUR"
                disabled
            />

        </div>

        <flux:separator />

        <flux:heading size="lg">Sales period</flux:heading>

        <div class="grid gap-4 md:grid-cols-2">

            <flux:input
                label="Sales open (UTC)"
                type="datetime-local"
                wire:model="salesStart"
            />

            <flux:input
                label="Sales close (UTC)"
                type="datetime-local"
                wire:model="salesEnd"
            />

        </div>

        <flux:field variant="inline">
            <flux:checkbox wire:model="isActive" />
            <flux:label>Ticket type active</flux:label>
        </flux:field>

        <div class="flex justify-end gap-3">

            @if ($editingId)

                <flux:button
                    type="button"
                    wire:click="resetForm"
                >
                    Cancel
                </flux:button>

            @endif

            <flux:button
                variant="primary"
                type="submit"
            >
                Save ticket type
            </flux:button>

        </div>

    </form>

    <div class="overflow-x-auto rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">

                <tr>
                    <th class="p-4">Ticket type</th>
                    <th class="p-4">Event</th>
                    <th class="p-4">Price</th>
                    <th class="p-4">Capacity</th>
                    <th class="p-4">Status</th>
                    <th class="p-4"></th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->ticketTypes as $ticket)

                    <tr wire:key="ticket-type-{{ $ticket->id }}">

                        <td class="p-4 font-medium">
                            {{ $ticket->name }}
                        </td>

                        <td class="p-4">
                            @if ($ticket->event)
                                <a
                                    href="{{ route('admin.events.show', $ticket->event) }}"
                                    wire:navigate
                                    class="hover:underline"
                                >
                                    {{ $ticket->event->title }}
                                </a>
                            @else
                                <flux:badge color="zinc">
                                    Unassigned
                                </flux:badge>
                            @endif
                        </td>

                        <td class="p-4">

                            {{ $ticket->price === 0
                                ? 'Free'
                                : '€' . number_format($ticket->price / 100, 2) }}

                        </td>

                        <td class="p-4">
                            {{ $ticket->capacity }}
                        </td>

                        <td class="p-4">

                            <flux:badge
                                :color="$ticket->is_active ? 'green' : 'zinc'"
                            >
                                {{ $ticket->is_active ? 'Active' : 'Inactive' }}
                            </flux:badge>

                        </td>

                        <td class="p-4">

                            <div class="flex justify-end gap-2">

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="pencil-square"
                                    wire:click="edit({{ $ticket->id }})"
                                >
                                    Edit
                                </flux:button>

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    wire:confirm="Change this ticket type's availability?"
                                    wire:click="toggleActive({{ $ticket->id }})"
                                >
                                    {{ $ticket->is_active
                                        ? 'Deactivate'
                                        : 'Activate' }}
                                </flux:button>

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6"
                            class="p-12 text-center text-zinc-500">
                            No ticket types have been created.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>