<div class="space-y-6">

    <div class="flex items-center justify-between">

        <div>
            <flux:heading size="xl">
                {{ $event->title }}
            </flux:heading>

            <flux:text>
                {{ $event->starts_at->format('d M Y, H:i') }}
                · {{ $event->venue }}
            </flux:text>
        </div>

        <flux:button
            icon="pencil-square"
            :href="route('admin.events.edit', $event)"
            wire:navigate
        >
            Edit event
        </flux:button>

    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        @foreach ([
            'Capacity' => $event->capacity ?? '—',
            'Ticket Types' => $event->ticketTypes->count(),
            'Tickets issued' => '—',
            'Revenue' => '—',
        ] as $label => $value)

            <div class="rounded-xl border border-zinc-200
                        p-5 dark:border-zinc-700">

                <flux:text>{{ $label }}</flux:text>

                <div class="mt-2 text-3xl font-semibold">
                    {{ $value }}
                </div>

            </div>

        @endforeach

    </div>

    <div class="rounded-xl border border-zinc-200
                p-6 dark:border-zinc-700 space-y-4">

        <div class="flex items-center justify-between">

            <flux:heading size="lg">
                Ticket Types
            </flux:heading>

            <flux:button
                size="sm"
                icon="plus"
                :href="route('admin.ticket-types.index', [
                    'event' => $event->id
                ])"
                wire:navigate
            >
                Add ticket type
            </flux:button>

        </div>

        @forelse ($event->ticketTypes as $ticketType)

            <div class="flex items-center justify-between
                        border-b pb-4 dark:border-zinc-700">

                <div>
                    <div class="font-medium">
                        {{ $ticketType->name }}
                    </div>

                    <flux:text>
                        Capacity: {{ $ticketType->capacity }}
                    </flux:text>
                </div>

                <div class="font-semibold">
                    {{ $ticketType->price === 0
                        ? 'Free'
                        : $ticketType->currency . ' ' .
                          number_format($ticketType->price / 100, 2) }}
                </div>

            </div>

        @empty

            <flux:text>No ticket types configured.</flux:text>

        @endforelse

        {{-- Assigned Speakers --}}

<div class="ple-form-section space-y-4">

    <div class="flex items-center justify-between">

        <flux:heading size="lg">
            Speakers
        </flux:heading>

        <flux:button
            size="sm"
            icon="microphone"
            :href="route('admin.speakers.index')"
            wire:navigate
        >
            Manage speakers
        </flux:button>

    </div>

    @forelse ($event->speakers as $speaker)

        <div
            wire:key="event-speaker-{{ $speaker->id }}"
            class="flex items-center gap-4
                   border-b border-zinc-200 py-4
                   last:border-b-0 dark:border-zinc-700"
        >

            @if ($speaker->image_url)

                <img
                    src="{{ $speaker->image_url }}"
                    alt="{{ $speaker->name }}"
                    class="size-14 rounded-lg object-cover"
                />

            @else

                <flux:avatar :name="$speaker->name" />

            @endif

            <div class="flex-1">

                <div class="font-semibold">
                    {{ $speaker->name }}
                </div>

                <flux:text size="sm">
                    {{ $speaker->role }}
                </flux:text>

                @if ($speaker->pivot->talk_title)

                    <div class="mt-1 text-sm font-medium">
                        {{ $speaker->pivot->talk_title }}
                    </div>

                @endif

            </div>

            <flux:button
                size="sm"
                variant="ghost"
                icon="pencil-square"
                :href="route('admin.speakers.edit', $speaker)"
                wire:navigate
            >
                Edit
            </flux:button>

        </div>

    @empty

        <flux:text class="py-6">
            No speakers assigned to this event.
        </flux:text>

    @endforelse

</div>
    </div>

</div>