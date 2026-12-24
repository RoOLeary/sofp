<div class="space-y-6" wire:poll.10s>

    {{-- Header --}}

    <div>

        <flux:heading size="xl">
            {{ __('Reporting') }}
        </flux:heading>

        <flux:text>
            {{ __('Live registrations, inventory and admissions · refreshes every 10 seconds.') }}
        </flux:text>

    </div>

    {{-- Event filter --}}

    <div class="flex flex-wrap items-end gap-4">

        <div class="w-full max-w-2xl flex-1">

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

        <form
            method="POST"
            action="{{ route('admin.reports.export') }}"
        >
            @csrf

            <input
                type="hidden"
                name="event_id"
                value="{{ $eventId }}"
            >

            <flux:button
                type="submit"
                icon="arrow-down-tray"
                wire:loading.attr="disabled"
            >
                {{ __('Download CSV') }}
            </flux:button>

        </form>

        {{-- Future CRM integrations --}}

        <flux:dropdown position="bottom" align="end">
            <flux:button
                type="button"
                icon="arrow-up-tray"
                icon:trailing="chevron-down"
            >
                {{ __('Export to') }}
            </flux:button>

            <flux:menu>
                <flux:menu.item disabled>
                    Salesforce
                </flux:menu.item>

                <flux:menu.item disabled>
                    HubSpot
                </flux:menu.item>

                <flux:menu.separator />

                <div class="px-3 py-2">
                    <flux:text size="xs">
                        {{ __('Integrations coming soon') }}
                    </flux:text>
                </div>
            </flux:menu>
        </flux:dropdown>


    </div>

    {{-- Reporting statistics --}}

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">

        @foreach ([
            'Orders' => [
                'value' => $this->summary['orders'],
                'icon' => 'shopping-bag',
            ],

            'Tickets issued' => [
                'value' => $this->summary['issued'],
                'icon' => 'ticket',
            ],

            'Check-ins' => [
                'value' => $this->summary['check_ins'],
                'icon' => 'qr-code',
            ],

            'Attendance' => [
                'value' => \App\Support\LocalisedFormat::percent($this->summary['attendance_percent']),
                'icon' => 'chart-bar',
            ],

            'Still valid' => [
                'value' => $this->summary['valid'],
                'icon' => 'check-circle',
            ],

            'Customers' => [
                'value' => $this->summary['customers'],
                'icon' => 'users',
            ],

        ] as $label => $stat)

            <div class="rounded-xl border border-zinc-200
                        p-5 dark:border-zinc-700">

                <div class="flex items-start justify-between gap-3">

                    <flux:text>
                        {{ __($label) }}
                    </flux:text>

                    <div class="flex size-10 shrink-0 items-center
                                justify-center rounded-xl
                                bg-[#e85b3f]/10 text-[#e85b3f]">

                        <flux:icon
                            :name="$stat['icon']"
                            class="size-5"
                        />

                    </div>

                </div>

                <div class="mt-3 text-3xl font-semibold
                            tracking-tight">

                    {{ is_numeric($stat['value']) ? \App\Support\LocalisedFormat::number($stat['value']) : $stat['value'] }}

                </div>

            </div>

        @endforeach

    </div>

    {{-- Demo information --}}

    <div class="flex items-start gap-3 rounded-xl
                border border-amber-200 bg-amber-50 p-4
                dark:border-amber-900 dark:bg-amber-950">

        <flux:icon.information-circle
            class="mt-0.5 size-5 shrink-0 text-amber-600"
        />

        <div class="space-y-2">

            <flux:heading>
                {{ __('Live registration reporting') }}
            </flux:heading>

            <flux:text size="sm">

                {{ __('Paid ticket reporting will be enabled with Stripe. Attendance is calculated as redeemed / (valid + redeemed). Remaining capacity reflects ticketing inventory.') }}

            </flux:text>

        </div>

    </div>

    {{-- Inventory report --}}

    <div class="overflow-hidden rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <div class="border-b border-zinc-200
                    p-5 dark:border-zinc-700">

            <flux:heading size="lg">
                {{ __('Ticket inventory') }}
            </flux:heading>

            <flux:text size="sm">
                {{ __('Issued tickets, admissions and remaining capacity.') }}
            </flux:text>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm">

                <thead class="bg-zinc-50 dark:bg-zinc-800">

                    <tr>
                        <th class="p-4">{{ __('Event') }}</th>
                        <th class="p-4">{{ __('Ticket type') }}</th>
                        <th class="p-4">{{ __('Type capacity') }}</th>
                        <th class="p-4">{{ __('Issued') }}</th>
                        <th class="p-4">{{ __('Checked in') }}</th>
                        <th class="p-4">{{ __('Remaining capacity') }}</th>
                    </tr>

                </thead>

                <tbody class="divide-y divide-zinc-200
                              dark:divide-zinc-700">

                    @forelse ($this->ticketTypes as $type)

                        <tr
                            wire:key="report-type-{{ $type['id'] }}"
                            class="hover:bg-zinc-50
                                   dark:hover:bg-zinc-800"
                        >

                            <td class="p-4">
                                {{ $type['event'] }}
                            </td>

                            <td class="p-4 font-medium">
                                {{ $type['name'] }}
                            </td>

                            <td class="p-4">
                                {{ $type['capacity'] === null ? '—' : \App\Support\LocalisedFormat::number($type['capacity']) }}
                            </td>

                            <td class="p-4">
                                {{ $type['issued'] === null ? '—' : \App\Support\LocalisedFormat::number($type['issued']) }}
                            </td>

                            <td class="p-4">
                                {{ $type['redeemed'] === null ? '—' : \App\Support\LocalisedFormat::number($type['redeemed']) }}
                            </td>

                            <td class="p-4">

                                <flux:badge
                                    :color="$type['remaining'] > 0
                                        ? 'green'
                                        : 'red'"
                                >
                                    {{ $type['remaining'] === null ? '—' : \App\Support\LocalisedFormat::number($type['remaining']) }}
                                </flux:badge>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="p-8 text-center text-zinc-500">

                                {{ __('No ticket types found.') }}

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>