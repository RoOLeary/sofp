<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                Edit event
            </flux:heading>

            <flux:text>
                {{ $event->title }}
            </flux:text>

        </div>

        <flux:button
            icon="arrow-left"
            :href="route('admin.events.show', $event)"
            wire:navigate
        >
            Back to event
        </flux:button>

    </div>

    {{-- Event details --}}

    <livewire:forms.event-form :event="$event" />

    <flux:separator />

    {{-- Ticket Types --}}

    <livewire:forms.event-ticket-types :event="$event" />

    <flux:separator />

    {{-- Talks and Sessions --}}

    <livewire:forms.event-talks :event="$event" />

</div>