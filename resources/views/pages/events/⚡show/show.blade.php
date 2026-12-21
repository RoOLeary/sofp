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
            'Ticket Types' => $ticketTypeCount,
            'Talks & Sessions' => $talkCount,
            'Revenue' => '—',
        ] as $label => $value)

            <div class="rounded-xl border border-zinc-200
                        p-5 dark:border-zinc-700">

                <flux:text>
                    {{ $label }}
                </flux:text>

                <div class="mt-2 text-3xl font-semibold">
                    {{ $value }}
                </div>

            </div>

        @endforeach

    </div>

    {{-- Ticket Types --}}

    <livewire:forms.event-ticket-types :event="$event" />

    {{-- Talks and Sessions --}}

    <livewire:forms.event-talks :event="$event" />

</div>