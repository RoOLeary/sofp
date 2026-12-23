<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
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

    <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Event directory</flux:heading>
        <div class="w-full max-w-sm">
        <flux:input
            icon="magnifying-glass"
            placeholder="Search events..."
            wire:model.live.debounce.300ms="search"
        />
        </div>
    </div>

    <div class="overflow-x-auto">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="p-4">Event</th>
                    <th class="p-4">Category</th>
                    <th class="p-4">Date</th>
                    <th class="p-4">Ticket types</th>
                    <th class="p-4">Status</th>
                    <th class="p-4 text-right">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200
                          dark:divide-zinc-700">

                @forelse ($this->events as $event)

                    <tr wire:key="event-{{ $event->id }}" class="transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/60">

                        <td class="p-4 font-medium">
                            <div class="flex items-center gap-3">
                                @if ($event->image_url)
                                    <img src="{{ $event->image_url }}" alt="" class="size-12 shrink-0 rounded-lg object-cover" />
                                @else
                                    <div class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-500 dark:bg-zinc-800"><flux:icon.calendar-days class="size-5" /></div>
                                @endif
                            <a class="hover:underline"
                                href="{{ route('admin.events.show', $event) }}"
                                wire:navigate
                            >
                                {{ $event->title }}
                            </a>
                            </div>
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

    <div class="border-t border-zinc-200 p-4 dark:border-zinc-700">{{ $this->events->links() }}</div>
    </section>

</div>
