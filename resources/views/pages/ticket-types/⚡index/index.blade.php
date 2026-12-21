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

    @error('availability')
        <div class="rounded-lg bg-red-50 p-4 text-sm
                    text-red-700 dark:bg-red-950 dark:text-red-300">
            {{ $message }}
        </div>
    @enderror

    <form
        wire:submit="save"
        class="max-w-3xl space-y-6 rounded-xl border
               border-zinc-200 p-6 dark:border-zinc-700"
    >

        <flux:heading size="lg">
            {{ $editingId ? 'Edit ticket type' : 'Create ticket type' }}
        </flux:heading>

        <flux:select
            label="Event (optional)"
            wire:model.live="eventId"
            :disabled="$editingId !== null"
        >
            <flux:select.option value="">
                Unassigned — assign later
            </flux:select.option>

            @foreach ($this->events as $event)
                <flux:select.option value="{{ $event->id }}">
                    {{ $event->title }}
                </flux:select.option>
            @endforeach
        </flux:select>

        @if ($eventId === '')
            <flux:text size="sm">
                This ticket type will remain inactive until
                it has been assigned to an event.
            </flux:text>
        @endif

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

        <flux:heading size="lg">
            Sales period
        </flux:heading>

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

        @if ($eventId !== '')
            <flux:field variant="inline">
                <flux:checkbox wire:model="isActive" />
                <flux:label>Ticket type active</flux:label>
            </flux:field>
        @else
            <flux:badge color="zinc">
                Awaiting event assignment
            </flux:badge>
        @endif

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
                    <th class="p-4 text-right">Actions</th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200
                          dark:divide-zinc-700">

                @forelse ($this->ticketTypes as $ticket)

                    <tr
                        wire:key="ticket-type-{{ $ticket->id }}"
                        class="hover:bg-zinc-50 dark:hover:bg-zinc-800"
                    >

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
                                <flux:text size="sm">
                                    No event assigned
                                </flux:text>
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

                            @if (!$ticket->event_id)
                                <flux:badge color="amber">
                                    Unassigned
                                </flux:badge>
                            @elseif ($ticket->is_active)
                                <flux:badge color="green">
                                    Active
                                </flux:badge>
                            @else
                                <flux:badge color="zinc">
                                    Inactive
                                </flux:badge>
                            @endif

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

                                @if ($ticket->event_id)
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
                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td
                            colspan="6"
                            class="p-12 text-center text-zinc-500"
                        >
                            No ticket types have been created.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>