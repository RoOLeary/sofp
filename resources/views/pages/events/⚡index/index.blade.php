<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Events</flux:heading>
            <flux:text>Manage your events and ticket inventory.</flux:text>
        </div>

        <flux:button
            variant="primary"
            icon="plus"
            :href="route('admin.events.create')"
            wire:navigate
        >
            Create event
        </flux:button>
    </div>

    <div class="max-w-sm">
        <flux:input
            icon="magnifying-glass"
            placeholder="Search events..."
            wire:model.live.debounce.300ms="search"
        />
    </div>

    <div class="overflow-x-auto rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="p-4">Event</th>
                    <th class="p-4">Category</th>
                    <th class="p-4">Date</th>
                    <th class="p-4">Ticket types</th>
                    <th class="p-4">Status</th>
                    <th class="p-4"></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200
                          dark:divide-zinc-700">

                @forelse ($this->events as $event)

                    <tr wire:key="event-{{ $event->id }}">

                        <td class="p-4 font-medium">
                            <a
                                href="{{ route('admin.events.show', $event) }}"
                                wire:navigate
                            >
                                {{ $event->title }}
                            </a>
                        </td>

                        <td class="p-4">
                            {{ $event->category?->name ?? '—' }}
                        </td>

                        <td class="p-4">
                            {{ $event->starts_at->format('d M Y') }}
                        </td>

                        <td class="p-4">
                            {{ $event->ticket_types_count }}
                        </td>

                        <td class="p-4">
                            <flux:badge
                                :color="$event->status === 'published'
                                    ? 'green'
                                    : 'zinc'"
                            >
                                {{ ucfirst($event->status) }}
                            </flux:badge>
                        </td>

                        <td class="p-4 text-right">
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="pencil-square"
                                :href="route('admin.events.edit', $event)"
                                wire:navigate
                            >
                                Edit
                            </flux:button>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6"
                            class="p-12 text-center text-zinc-500">
                            No events found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->events->links() }}

</div>