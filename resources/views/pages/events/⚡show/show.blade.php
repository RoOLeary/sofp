<div class="space-y-6">

    {{-- Event header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                {{ $event->title }}
            </flux:heading>

            <flux:text>
                {{ $event->starts_at->format('d M Y, H:i') }}
                · {{ $event->venueRecord?->name
                    ?? $event->venue
                    ?? 'No venue assigned' }}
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

    {{-- Statistics --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        @foreach ([
            'Capacity' => $event->capacity ?? '—',
            'Ticket Types' => $event->ticketTypes->count(),
            'Talks & Sessions' => $talkCount,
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

    {{-- Ticket Types --}}
    <section class="rounded-xl border border-zinc-200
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
                    {{ (int) $ticketType->price === 0
                        ? 'Free'
                        : $ticketType->currency . ' ' .
                          number_format($ticketType->price / 100, 2) }}
                </div>

            </div>

        @empty

            <flux:text>No ticket types configured.</flux:text>

        @endforelse

    </section>
   
    <livewire:forms.event-talks :event="$event" />

</div>