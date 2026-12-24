<div class="space-y-6" wire:poll.10s>

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-3">

        <div>

            <flux:heading size="xl">
                {{ __('Check-ins') }}
            </flux:heading>

            <flux:text>
                {{ __('Accepted admissions · refreshes every 10 seconds.') }}
            </flux:text>

        </div>

        <flux:button
            variant="primary"
            icon="qr-code"
            :href="route('admin.scanner')"
            wire:navigate
        >
            {{ __('Open scanner') }}
        </flux:button>

    </div>

    {{-- Event filter --}}

    <div class="max-w-2xl">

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

    </div>

    {{-- Check-ins table --}}

    <div class="overflow-x-auto rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">

                <tr>
                    <th class="p-4">{{ __('Time (UTC)') }}</th>
                    <th class="p-4">{{ __('Attendee') }}</th>
                    <th class="p-4">{{ __('Event') }}</th>
                    <th class="p-4">{{ __('Ticket') }}</th>
                    <th class="p-4">{{ __('Method') }}</th>
                    <th class="p-4">{{ __('Operator') }}</th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200
                          dark:divide-zinc-700">

                @forelse ($this->checkIns as $checkIn)

                    <tr
                        wire:key="check-in-{{ $checkIn->id }}"
                        class="hover:bg-zinc-50
                               dark:hover:bg-zinc-800"
                    >

                        {{-- Check-in time --}}

                        <td class="whitespace-nowrap p-4">

                            {{ $checkIn->checked_in_at
                                ->format('d M Y H:i:s') }}

                        </td>

                        {{-- Attendee --}}

                        <td class="p-4">
                            {{ $checkIn->ticket->attendee_name }}
                        </td>

                        {{-- Event --}}

                        <td class="p-4">
                            {{ $checkIn->event->title }}
                        </td>

                        {{-- Ticket reference --}}

                        <td class="p-4">

                            <a
                                wire:navigate
                                class="font-medium hover:underline"
                                href="{{ route('admin.tickets.show', $checkIn->ticket) }}"
                            >
                                {{ $checkIn->ticket->reference }}
                            </a>

                        </td>

                        {{-- Redemption method --}}

                        <td class="p-4">
                            {{ __(ucfirst($checkIn->method)) }}
                        </td>

                        {{-- Operator --}}

                        <td class="p-4">

                            {{ $checkIn->operator?->name
                                ?? ($checkIn->supabase_operator_id
                                    ? 'Event Staff'
                                    : 'Former staff member') }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6"
                            class="p-8 text-center text-zinc-500">

                            No successful check-ins yet.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Pagination --}}

    {{ $this->checkIns->links() }}

</div>