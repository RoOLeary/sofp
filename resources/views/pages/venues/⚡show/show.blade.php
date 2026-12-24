<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ $venue->name }}
            </flux:heading>

            <flux:text>
                {{ $venue->address ?: 'No address configured' }}
            </flux:text>
        </div>

        <div class="flex gap-2">

            <flux:button
                icon="arrow-left"
                :href="route('admin.venues.index')"
                wire:navigate
            >
                {{ __('Venues') }}
            </flux:button>

            <flux:button
                variant="primary"
                icon="pencil-square"
                :href="route('admin.venues.edit', $venue)"
                wire:navigate
            >
                {{ __('Edit venue') }}
            </flux:button>

        </div>

    </div>

    {{-- Overview statistics --}}
    <div class="grid gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-zinc-200
                    dark:border-zinc-700 p-5">

            <flux:text>{{ __('Related events') }}</flux:text>

            <div class="mt-2 text-3xl font-semibold">
                {{ $this->events->count() }}
            </div>

        </div>

        <div class="rounded-xl border border-zinc-200
                    dark:border-zinc-700 p-5">

            <flux:text>{{ __('Related talks') }}</flux:text>

            <div class="mt-2 text-3xl font-semibold">
                {{ $this->talks->count() }}
            </div>

        </div>

        <div class="rounded-xl border border-zinc-200
                    dark:border-zinc-700 p-5">

            <flux:text>{{ __('Coordinates') }}</flux:text>

            <div class="mt-3">

                @if (
                    $venue->latitude !== null &&
                    $venue->longitude !== null
                )
                    <flux:badge color="green">
                        Configured
                    </flux:badge>
                @else
                    <flux:badge color="zinc">
                        Not configured
                    </flux:badge>
                @endif

            </div>

        </div>

    </div>

    {{-- Venue information --}}
    <div class="rounded-xl border border-zinc-200
                dark:border-zinc-700 overflow-hidden">

        <div class="bg-zinc-900 p-6 text-white">

            <div class="flex items-center gap-4">

                <flux:icon.map-pin class="size-10" />

                <div>
                    <div class="text-xl font-semibold">
                        {{ $venue->name }}
                    </div>

                    <div class="text-sm text-zinc-400">
                        {{ $venue->slug }}
                    </div>
                </div>

            </div>

        </div>

        <div class="divide-y divide-zinc-200
                    dark:divide-zinc-700">

            @foreach ([
                'Address' => $venue->address,
                'General information' => $venue->information,
                'Accessibility' => $venue->accessibility,
                'Directions' => $venue->directions,
            ] as $label => $value)

                <div class="p-5 space-y-2">

                    <flux:heading>
                        {{ $label }}
                    </flux:heading>

                    <flux:text class="whitespace-pre-line">
                        {{ $value ?: 'Not provided.' }}
                    </flux:text>

                </div>

            @endforeach

        </div>

    </div>

    {{-- Related events --}}
    <section class="rounded-xl border border-zinc-200
                    dark:border-zinc-700 overflow-hidden">

        <div class="p-5 border-b border-zinc-200
                    dark:border-zinc-700">

            <flux:heading size="lg">
                {{ __('Related events') }}
            </flux:heading>

            <flux:text size="sm">
                {{ __('Events associated with this venue directly or through talks.') }}
            </flux:text>

        </div>

        <div class="divide-y divide-zinc-200
                    dark:divide-zinc-700">

            @forelse ($this->events as $event)

                <a
                    href="{{ route('admin.events.show', $event) }}"
                    wire:navigate
                    class="flex items-center justify-between gap-4 p-4
                           hover:bg-zinc-50 dark:hover:bg-zinc-800"
                >

                    <div class="flex items-center gap-4">

                        @if ($event->image_url)
                            <img
                                src="{{ $event->image_url }}"
                                alt="{{ $event->title }}"
                                class="size-14 rounded-lg object-cover"
                            />
                        @else
                            <div class="flex size-14 items-center
                                        justify-center rounded-lg
                                        bg-zinc-100 dark:bg-zinc-800">
                                <flux:icon.calendar class="size-6" />
                            </div>
                        @endif

                        <div>

                            <div class="font-semibold">
                                {{ $event->title }}
                            </div>

                            <flux:text size="sm">
                                {{ $event->starts_at?->format('d M Y, H:i') }}
                            </flux:text>

                        </div>

                    </div>

                    <div class="flex items-center gap-3">

                        <flux:badge>
                            {{ __(ucfirst($event->status)) }}
                        </flux:badge>

                        <flux:icon.chevron-right class="size-4" />

                    </div>

                </a>

            @empty

                <div class="p-8 text-center">
                    <flux:text>
                        {{ __('No related events yet.') }}
                    </flux:text>
                </div>

            @endforelse

        </div>

    </section>

    {{-- Related talks --}}
    <section class="rounded-xl border border-zinc-200
                    dark:border-zinc-700 overflow-hidden">

        <div class="border-b border-zinc-200
                    dark:border-zinc-700 p-5">

            <flux:heading size="lg">
                {{ __('Talks & Sessions') }}
            </flux:heading>

            <flux:text size="sm">
                {{ __('Programme items taking place at this venue.') }}
            </flux:text>

        </div>

        <div class="divide-y divide-zinc-200
                    dark:divide-zinc-700">

            @forelse ($this->talks as $talk)

                <a
                    href="{{ route('admin.talks.show', $talk) }}"
                    wire:navigate
                    class="flex items-center justify-between gap-4 p-4
                           hover:bg-zinc-50 dark:hover:bg-zinc-800"
                >

                    <div>

                        <div class="font-semibold">
                            {{ $talk->title }}
                        </div>

                        <flux:text size="sm">
                            {{ $talk->speakers->pluck('name')->join(', ') ?: 'No speaker assigned' }}
                        </flux:text>

                        @if ($talk->event)

                            <flux:text size="sm">
                                {{ $talk->event->title }}
                            </flux:text>

                        @endif

                    </div>

                    <flux:icon.chevron-right class="size-4 shrink-0" />

                </a>

            @empty

                <div class="p-8 text-center">
                    <flux:text>
                        {{ __('No related talks yet.') }}
                    </flux:text>
                </div>

            @endforelse

        </div>

    </section>

</div>