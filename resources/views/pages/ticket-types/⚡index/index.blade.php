<div class="space-y-6">

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                {{ __('Ticket Types') }}
            </flux:heading>

            <flux:text>
                {{ __('Manage event admission, pricing and ticket inventory.') }}
            </flux:text>

        </div>

        <flux:button
            variant="primary"
            icon="plus"
            :href="route('admin.ticket-types.create',
                $eventId !== '' ? ['event' => $eventId] : [])"
            wire:navigate
        >
            {{ __('New ticket type') }}
        </flux:button>

    </div>

    {{-- Notifications --}}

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

    {{-- Overview --}}

    <div class="overflow-hidden rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        {{-- Filters --}}

        <div class="space-y-4 border-b border-zinc-200
                    p-4 dark:border-zinc-700">

            <div class="grid items-end gap-3
                        sm:grid-cols-2
                        xl:grid-cols-[minmax(0,2fr)_1fr_1fr_auto]">

                <flux:input
                    :label="__('Search')"
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    :placeholder="__('Search ticket types or events...')"
                />

                <flux:select
                    :label="__('Event')"
                    wire:model.live="eventId"
                >

                    <flux:select.option value="">
                        {{ __('All events') }}
                    </flux:select.option>

                    @foreach ($this->events as $event)

                        <flux:select.option value="{{ $event->id }}">
                            {{ $event->selectionLabel() }}
                        </flux:select.option>

                    @endforeach

                </flux:select>

                <flux:select
                    :label="__('Status')"
                    wire:model.live="status"
                >

                    <flux:select.option value="">
                        {{ __('All statuses') }}
                    </flux:select.option>

                    <flux:select.option value="active">
                        {{ __('Active') }}
                    </flux:select.option>

                    <flux:select.option value="inactive">
                        {{ __('Inactive') }}
                    </flux:select.option>

                    <flux:select.option value="unassigned">
                        {{ __('Unassigned') }}
                    </flux:select.option>

                </flux:select>

                <flux:button
                    variant="ghost"
                    icon="x-mark"
                    wire:click="resetFilters"
                >
                    {{ __('Clear filters') }}
                </flux:button>

            </div>

            <flux:text size="sm">

                {{ trans_choice(':count ticket types', $this->ticketTypes->count()) }}
                found

            </flux:text>

        </div>

        {{-- Ticket types table --}}

        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm">

                <thead class="bg-zinc-50 dark:bg-zinc-900">

                    <tr>

                        <th class="p-4">{{ __('Ticket type') }}</th>
                        <th class="p-4">{{ __('Event') }}</th>
                        <th class="p-4">{{ __('Price') }}</th>
                        <th class="p-4">{{ __('Capacity') }}</th>
                        <th class="p-4">{{ __('Status') }}</th>
                        <th class="p-4 text-right">{{ __('Actions') }}</th>

                    </tr>

                </thead>

                <tbody class="divide-y divide-zinc-200
                              dark:divide-zinc-700">

                    @forelse ($this->ticketTypes as $ticket)

                        <tr
                            wire:key="ticket-type-{{ $ticket->id }}"
                            class="hover:bg-zinc-50
                                   dark:hover:bg-zinc-800"
                        >

                            {{-- Ticket name --}}

                            <td class="p-4">

                                <div class="flex items-center gap-3">

                                    <div class="flex size-11 shrink-0
                                                items-center justify-center
                                                rounded-xl bg-[#e85b3f]/10
                                                text-[#e85b3f]">

                                        <flux:icon.ticket class="size-5" />

                                    </div>

                                    <div class="min-w-0">

                                        <a
                                            href="{{ route('admin.ticket-types.edit', $ticket) }}"
                                            wire:navigate
                                            class="font-semibold hover:underline"
                                        >
                                            {{ $ticket->name }}
                                        </a>

                                        @if ($ticket->description)

                                            <flux:text size="sm">
                                                {{ Str::limit($ticket->description, 55) }}
                                            </flux:text>

                                        @endif

                                    </div>

                                </div>

                            </td>

                            {{-- Event --}}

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
                                        {{ __('No event assigned') }}
                                    </flux:text>

                                @endif

                            </td>

                            {{-- Price --}}

                            <td class="whitespace-nowrap p-4 font-semibold">

                                @if ($ticket->price === 0)

                                    Free

                                @else

                                    {{ $ticket->currency === 'EUR'
                                        ? '€'
                                        : $ticket->currency . ' ' }}

                                    {{ number_format($ticket->price / 100, 2) }}

                                @endif

                            </td>

                            {{-- Capacity --}}

                            <td class="p-4">

                                <div class="font-medium">
                                    {{ number_format($ticket->capacity) }}
                                </div>

                                <flux:text size="sm">
                                    Max {{ $ticket->max_per_order }} per order
                                </flux:text>

                            </td>

                            {{-- Status --}}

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

                            {{-- Actions --}}

                            <td class="p-4">

                                <div class="flex justify-end gap-2">

                                    <flux:button
                                        size="sm"
                                        icon="pencil-square"
                                        :href="route('admin.ticket-types.edit', $ticket)"
                                        wire:navigate
                                    >
                                        {{ __('Edit') }}
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="document-duplicate"
                                        wire:click="duplicate({{ $ticket->id }})"
                                        wire:confirm="{{ __('Create an unassigned copy of this ticket type?') }}"
                                        aria-label="{{ __('Duplicate ticket type') }}"
                                    />

                                    @if ($ticket->event_id)

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            wire:click="toggleActive({{ $ticket->id }})"
                                            wire:confirm="{{ __('Change this ticket type\'s availability?') }}"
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

                            <td colspan="6" class="p-12 text-center">

                                <div class="space-y-3">

                                    <flux:icon.ticket
                                        class="mx-auto size-10 text-zinc-400"
                                    />

                                    <flux:heading>
                                        {{ __('No ticket types found') }}
                                    </flux:heading>

                                    <flux:text>
                                        {{ __('Create a ticket type or adjust your search filters.') }}
                                    </flux:text>

                                    <flux:button
                                        size="sm"
                                        icon="plus"
                                        :href="route('admin.ticket-types.create')"
                                        wire:navigate
                                    >
                                        {{ __('New ticket type') }}
                                    </flux:button>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>