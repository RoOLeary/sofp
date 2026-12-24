<div class="space-y-6" x-data="{ activeTab: 'details' }">

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ __('Edit event') }}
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
            {{ __('Back to event') }}
        </flux:button>

    </div>

    {{-- Navigation tabs --}}

    <div
        class="flex gap-6 overflow-x-auto border-b border-zinc-200
               dark:border-zinc-700"
        role="group"
        aria-label="{{ __('Event editing sections') }}"
    >

        @foreach ([
            'details' => 'Event details',
            'tickets' => 'Ticket types',
            'appearances' => 'Talks & Speakers',
        ] as $tab => $label)

            <button
                type="button"
                x-on:click="activeTab = '{{ $tab }}'"
                x-bind:aria-pressed="activeTab === '{{ $tab }}'"
                class="cursor-pointer whitespace-nowrap border-b-2 pb-3
                       text-sm font-medium transition-colors"
                x-bind:class="activeTab === '{{ $tab }}'
                    ? 'border-[#e85b3f] text-zinc-900 dark:text-white'
                    : 'border-transparent text-zinc-500 hover:text-zinc-900 dark:hover:text-white'"
            >
                {{ $label }}
            </button>

        @endforeach

    </div>

    {{-- Event details --}}

    <div x-show="activeTab === 'details'">

        <livewire:forms.event-form :event="$event" />

    </div>

    {{-- Ticket types --}}

    <div
        x-show="activeTab === 'tickets'"
        style="display: none;"
    >

        <livewire:forms.event-ticket-types :event="$event" />

    </div>

    {{-- Talks and speakers --}}

    <div
        x-show="activeTab === 'appearances'"
        style="display: none;"
    >

        <livewire:forms.event-talks :event="$event" />

    </div>

</div>
