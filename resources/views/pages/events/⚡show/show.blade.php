<div class="space-y-6">

    @php
        $data = $this->dashboard;
        $event = $data['event'];
        $stats = $data['overview'];
    @endphp

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:button
                variant="ghost"
                size="sm"
                icon="arrow-left"
                :href="route('admin.events.index')"
                wire:navigate
            >
                {{ __('All events') }}
            </flux:button>

            <flux:heading size="xl">
                {{ __('Event overview') }}
            </flux:heading>

        </div>

        <div class="flex flex-wrap gap-2">

            <x-api-inspector :record="$event" />

            <flux:button
                icon="arrow-path"
                wire:click="$refresh"
                wire:loading.attr="disabled"
            >
                {{ __('Refresh') }}
            </flux:button>

            <flux:button
                variant="primary"
                icon="pencil-square"
                :href="route('admin.events.edit', $event)"
                wire:navigate
            >
                {{ __('Edit event') }}
            </flux:button>

        </div>

    </div>

    {{-- Event identity --}}

    <section class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 overflow-hidden {{ $event->image_url ? 'grid lg:grid-cols-[minmax(0,320px)_1fr]' : '' }}">

        @if ($event->image_url)

            <img
                src="{{ $event->image_url }}"
                alt="{{ $event->title }}"
                class="h-48 w-full object-cover lg:h-full lg:max-h-96"
            />

        @endif

        <div class="min-w-0 space-y-4 p-5 sm:p-6">

            <div class="flex flex-wrap items-center gap-3">

                <h1 class="text-2xl font-bold tracking-tight
                           md:text-3xl">
                    {{ $event->title }}
                </h1>

                <flux:badge
                    :color="$event->status === 'published'
                        ? 'green' : 'zinc'"
                >
                    {{ __(ucfirst($event->status)) }}
                </flux:badge>

            </div>

            <div class="flex flex-wrap gap-x-6 gap-y-3">

                <div class="flex items-center gap-2">
                    <flux:icon.calendar-days
                        class="size-5 text-zinc-500"
                    />

                    <flux:text>
                        {{ $event->starts_at?->format('d M Y, H:i')
                            ?? 'Not scheduled' }}
                    </flux:text>
                </div>

                <div class="flex items-center gap-2">
                    <flux:icon.map-pin
                        class="size-5 text-zinc-500"
                    />

                    <flux:text>
                        {{ $event->venueRecord?->name
                            ?? $event->venue
                            ?? 'No venue assigned' }}
                    </flux:text>
                </div>

                @if ($event->ends_at)

                    <div class="flex items-center gap-2">

                        <flux:icon.clock
                            class="size-5 text-zinc-500"
                        />

                        <flux:text>
                            Ends {{ $event->ends_at->format('d M Y, H:i') }}
                        </flux:text>

                    </div>

                @endif

            </div>

            @if ($event->description)

                <flux:text class="max-w-4xl whitespace-pre-line">
                    {{ $event->description }}
                </flux:text>

            @endif

        </div>

    </section>

    {{-- Operational statistics --}}

    <div class="space-y-3">

        <div>
            <flux:heading size="lg">
                {{ __('Registration & attendance') }}
            </flux:heading>

            <flux:text size="sm">
                {{ __('Live mobile registrations.') }}
            </flux:text>
        </div>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">

            @foreach ([
                'Confirmed orders' => [
                    'value' => $stats['orders'],
                    'icon' => 'shopping-bag',
                    'color' => 'text-zinc-500',
                ],
                'Tickets issued' => [
                    'value' => $stats['issued'],
                    'icon' => 'ticket',
                    'color' => 'text-[#e85b3f]',
                ],
                'Checked in' => [
                    'value' => $stats['check_ins'],
                    'icon' => 'check-circle',
                    'color' => 'text-green-600',
                ],
                'Cancelled' => [
                    'value' => $stats['cancelled'],
                    'icon' => 'x-circle',
                    'color' => 'text-red-600',
                ],
            ] as $label => $metric)

                <div class="ple-stat min-w-0 p-4 sm:p-5">

                    <div class="flex flex-wrap items-center justify-between gap-2">

                        <flux:text size="sm">
                            {{ $label }}
                        </flux:text>

                        <flux:icon
                            :name="$metric['icon']"
                            class="size-5 {{ $metric['color'] }}"
                        />

                    </div>

                    <div class="mt-3 text-3xl font-semibold tabular-nums">

                        {{ number_format($metric['value']) }}

                    </div>

                </div>

            @endforeach

        </div>

    </div>

    {{-- Capacity and attendance --}}

    <div class="grid gap-4 lg:grid-cols-2">

        <section class="ple-panel p-5 space-y-4">

            <div class="flex items-center justify-between gap-3">

                <flux:heading size="lg">
                    {{ __('Event capacity') }}
                </flux:heading>

                <flux:icon.users class="size-5 text-[#e85b3f]" />

            </div>

            @if ($data['capacity'] !== null)

                <div class="flex items-end justify-between">

                    <div class="text-3xl font-bold tabular-nums">
                        {{ $data['capacityPercent'] ?? 0 }}%
                    </div>

                    <flux:text>
                        {{ number_format($data['used']) }}
                        / {{ number_format($data['capacity']) }}
                    </flux:text>

                </div>

                <div class="h-3 overflow-hidden rounded-full
                            bg-zinc-100 dark:bg-zinc-800">

                    <div
                        class="h-full rounded-full bg-[#e85b3f]"
                        style="width: {{ min(100, $data['capacityPercent'] ?? 0) }}%"
                    ></div>

                </div>

                <flux:text>
                    {{ number_format($data['remaining']) }}
                    remaining at event level.
                </flux:text>

            @else

                <div class="text-3xl font-bold">
                    {{ number_format($data['used']) }}
                </div>

                <flux:text>
                    {{ __('No event-wide capacity limit configured.') }}
                </flux:text>

            @endif

            <flux:text size="sm">
                {{ __('Includes all inventory-consuming tickets.') }}
            </flux:text>

        </section>

        <section class="ple-panel p-5 space-y-4">

            <div class="flex items-center justify-between gap-3">

                <flux:heading size="lg">
                    {{ __('Attendance') }}
                </flux:heading>

                <flux:icon.check-circle
                    class="size-5 text-green-600"
                />

            </div>

            <div class="flex items-end justify-between">

                <div class="text-3xl font-bold text-green-600
                            tabular-nums">

                    {{ $stats['attendance_percent'] }}%

                </div>

                <flux:text>
                    {{ number_format($stats['redeemed']) }}
                    / {{ number_format(
                        $stats['valid'] + $stats['redeemed']
                    ) }}
                </flux:text>

            </div>

            <div class="h-3 overflow-hidden rounded-full
                        bg-zinc-100 dark:bg-zinc-800">

                <div
                    class="h-full rounded-full bg-green-500"
                    style="width: {{ min(100, $stats['attendance_percent']) }}%"
                ></div>

            </div>

            <flux:text>
                {{ number_format($stats['valid']) }}
                valid tickets not yet redeemed.
            </flux:text>

            <flux:text size="sm">
                {{ __('Excludes cancelled tickets and demo orders.') }}
            </flux:text>

        </section>

    </div>

    {{-- Ticket inventory --}}

    <section class="ple-panel p-5 space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <div>

                <flux:heading size="lg">
                    {{ __('Ticket inventory') }}
                </flux:heading>

                <flux:text size="sm">
                    {{ $data['ticketTypeCount'] }} assigned ticket types
                </flux:text>

            </div>

            <flux:badge color="zinc">
                {{ $data['ticketTypeCount'] }} types
            </flux:badge>

        </div>

        <div class="grid gap-3 xl:grid-cols-2">
        @forelse ($data['ticketTypes'] as $type)

            <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">

                <div class="flex flex-wrap items-center
                            justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <div class="flex size-10 items-center
                                    justify-center rounded-lg
                                    bg-[#e85b3f]/10 text-[#e85b3f]">

                            <flux:icon.ticket class="size-5" />

                        </div>

                        <div>
                            <div class="font-semibold">
                                {{ $type['name'] }}
                            </div>

                            <flux:text size="sm">
                                Capacity: {{ $type['capacity'] }}
                            </flux:text>
                        </div>

                    </div>

                    <flux:badge
                        :color="$type['remaining'] > 0
                            ? 'green' : 'amber'"
                    >
                        {{ $type['remaining'] }} remaining
                    </flux:badge>

                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3
                            border-t border-zinc-200 pt-4
                            dark:border-zinc-700">

                    <div>
                        <flux:text size="sm">{{ __('Live issued') }}</flux:text>
                        <div class="text-xl font-semibold">
                            {{ $type['issued'] }}
                        </div>
                    </div>

                    <div>
                        <flux:text size="sm">{{ __('Redeemed') }}</flux:text>
                        <div class="text-xl font-semibold">
                            {{ $type['redeemed'] }}
                        </div>
                    </div>

                    <div>
                        <flux:text size="sm">{{ __('Capacity remaining') }}</flux:text>
                        <div class="text-xl font-semibold">
                            {{ $type['remaining'] }}
                        </div>
                    </div>

                </div>

            </div>

        @empty

            <div class="col-span-full rounded-xl border border-dashed
                        border-zinc-300 p-8 text-center
                        dark:border-zinc-700">

                <flux:icon.ticket
                    class="mx-auto mb-3 size-8 text-zinc-400"
                />

                <flux:text>{{ __('No ticket types assigned.') }}</flux:text>

            </div>

        @endforelse
        </div>

        <flux:text size="sm">
            {{ __('Remaining capacity respects both ticket-type and event-wide limits. Sales windows and publication restrictions are managed separately.') }}
        </flux:text>

    </section>

    {{-- Programme --}}

    <section class="ple-panel p-5 space-y-5">

        <flux:heading size="lg">
            {{ __('Programme') }}
        </flux:heading>

        <div class="grid grid-cols-2 gap-4">

            <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">

                <div class="flex items-center justify-between gap-2"><flux:text>{{ __('Talks & Sessions') }}</flux:text><flux:icon.calendar-days class="size-5 text-zinc-400" /></div>

                <div class="mt-2 text-3xl font-semibold">
                    {{ $data['talkCount'] }}
                </div>

            </div>

            <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">

                <div class="flex items-center justify-between gap-2"><flux:text>{{ __('Speakers') }}</flux:text><flux:icon.users class="size-5 text-zinc-400" /></div>

                <div class="mt-2 text-3xl font-semibold">
                    {{ $data['speakerCount'] }}
                </div>

            </div>

        </div>

        @foreach ($data['talks']->take(5) as $talk)

            <a
                href="{{ route('admin.talks.edit', $talk) }}"
                wire:navigate
                class="flex items-center justify-between gap-3
                       rounded-lg border border-zinc-200 p-4
                       transition hover:bg-zinc-50
                       dark:border-zinc-700
                       dark:hover:bg-zinc-800"
            >

                <div class="min-w-0">

                    <div class="font-medium">
                        {{ $talk->title }}
                    </div>

                    <flux:text size="sm">
                        {{ $talk->starts_at?->format('d M · H:i')
                            ?? 'Not scheduled' }}

                        · {{ $talk->speakers->pluck('name')->join(', ')
                            ?: 'No speakers assigned' }}
                    </flux:text>

                </div>

                <flux:icon.chevron-right
                    class="size-5 shrink-0 text-zinc-400"
                />

            </a>

        @endforeach

        @if ($data['talkCount'] > 5)

            <flux:text size="sm">
                {{ __('Showing the first five sessions. Manage the full programme in the event editor.') }}
            </flux:text>

        @endif

        @if ($data['speakerCount'] > 0)

            <flux:separator />

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">

                @foreach ($data['speakers'] as $speaker)

                    <a
                        href="{{ route('admin.speakers.edit', $speaker) }}"
                        wire:navigate
                        class="flex min-w-0 items-center gap-3 rounded-lg border border-zinc-200 p-3 transition hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800"
                    >

                        @if ($speaker->image_url)

                            <img
                                src="{{ $speaker->image_url }}"
                                alt="{{ $speaker->name }}"
                                class="size-9 rounded-full object-cover"
                            />

                        @else

                            <flux:avatar
                                size="sm"
                                :name="$speaker->name"
                            />

                        @endif

                        <span class="min-w-0 break-words text-sm font-medium">
                            {{ $speaker->name }}
                        </span>

                    </a>

                @endforeach

            </div>

        @endif

        @if ($data['talkCount'] === 0)

            <flux:text>{{ __('No programme sessions assigned.') }}</flux:text>

        @endif

    </section>

    {{-- Operational navigation --}}

    <div class="flex flex-wrap gap-3">

        <flux:button
            icon="chart-bar"
            :href="route('admin.reports.index')"
            wire:navigate
        >
            {{ __('Reports') }}
        </flux:button>

        <flux:button
            icon="qr-code"
            :href="route('admin.scanner')"
            wire:navigate
        >
            {{ __('Ticket Scanner') }}
        </flux:button>

        <flux:button
            icon="pencil-square"
            :href="route('admin.events.edit', $event)"
            wire:navigate
        >
            {{ __('Manage event') }}
        </flux:button>

    </div>

</div>
