<div class="space-y-8" wire:poll.10s>

    {{-- Page Header --}}

    <div class="ple-page-header flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                Dashboard
            </flux:heading>

            <div class="mt-1 flex items-center gap-2">

                <span class="size-2 rounded-full bg-green-500"></span>

                <flux:text size="sm">
                    Local ticketing operations · Live overview
                </flux:text>

            </div>

        </div>

        <flux:button
            variant="primary"
            class="shrink-0"
            icon="plus"
            :href="route('admin.events.create')"
            wire:navigate
        >
            Create event
        </flux:button>

    </div>

    {{-- Primary Statistics --}}

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        @foreach([
            [
                'Events',
                $this->summary['events'],
                'admin.events.index',
                'calendar',
                'Configured events'
            ],
            [
                'Tickets issued',
                $this->summary['issued'],
                'admin.tickets.index',
                'ticket',
                'Individual admissions'
            ],
            [
                'Orders',
                $this->summary['orders'],
                'admin.orders.index',
                'shopping-cart',
                'Confirmed demo orders'
            ],
            [
                'Check-ins',
                $this->summary['check_ins'],
                'admin.check-ins.index',
                'qr-code',
                'Successful admissions'
            ],
        ] as [$label, $value, $route, $icon, $description])

            <a
                href="{{ route($route) }}"
                wire:navigate
                class="ple-stat"
            >

                <div class="flex items-center justify-between">

                    <div class="ple-stat-label">
                        {{ $label }}
                    </div>

                    <div class="ple-stat-icon">

                        <flux:icon :name="$icon" class="size-5" />

                    </div>

                </div>

                <div class="ple-stat-value mt-3">
                    {{ number_format($value) }}
                </div>

                <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $description }}
                </div>

            </a>

        @endforeach

    </div>

    {{-- Financial and Attendance Overview --}}

    <div class="grid gap-4 md:grid-cols-2">

        <a
            href="{{ route('admin.reports.index') }}"
            wire:navigate
            class="ple-stat"
        >

            <div class="flex items-center justify-between">

                <div class="ple-stat-label">
                    Simulated order value
                </div>

                <div class="ple-stat-icon">
                    <flux:icon.credit-card class="size-5" />
                </div>

            </div>

            <div class="ple-stat-value mt-3">

                €{{ number_format(
                    $this->summary['simulated_total'] / 100,
                    2
                ) }}

            </div>

            <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                Test transactions · No funds collected
            </div>

        </a>

        <a
            href="{{ route('admin.reports.index') }}"
            wire:navigate
            class="ple-stat"
        >

            <div class="flex items-center justify-between">

                <div class="ple-stat-label">
                    Attendance
                </div>

                <div class="ple-stat-icon">
                    <flux:icon.users class="size-5" />
                </div>

            </div>

            <div class="ple-stat-value mt-3">
                {{ $this->summary['attendance_percent'] }}%
            </div>

            <div class="mt-4 h-2 overflow-hidden rounded-full
                        bg-zinc-100 dark:bg-zinc-700">

                <div
                    class="h-full rounded-full bg-green-500
                           transition-all duration-500"
                    style="width: {{ min(100, max(0,
                        $this->summary['attendance_percent']
                    )) }}%"
                ></div>

            </div>

            <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">

                {{ $this->summary['redeemed'] }}
                of
                {{ $this->summary['redeemed'] + $this->summary['valid'] }}
                eligible tickets redeemed

            </div>

        </a>

    </div>

    {{-- Upcoming Events and Recent Orders --}}

    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Upcoming Events --}}

        <div class="ple-panel">

            <div class="ple-panel-header">

                <flux:heading size="lg">
                    Upcoming events
                </flux:heading>

                <flux:icon.calendar class="size-5 text-zinc-400" />

            </div>

            <div class="divide-y divide-zinc-100 dark:divide-zinc-700">

                @forelse ($this->upcoming as $event)

                    <a
                        class="flex items-center justify-between gap-3 py-4"
                        href="{{ route('admin.events.show', $event) }}"
                        wire:navigate
                    >

                        <div class="flex items-center gap-3">

                            <div class="ple-list-icon">

                                <flux:icon.calendar class="size-5" />

                            </div>

                            <div>

                                <div class="font-semibold">
                                    {{ $event->title }}
                                </div>

                                <flux:text size="sm">
                                    {{ $event->starts_at->format('d M Y') }}
                                    · {{ $event->ticket_types_count }}
                                    ticket types
                                </flux:text>

                            </div>

                        </div>

                        <flux:badge
                            :color="$event->status === 'published'
                                ? 'green'
                                : 'zinc'"
                        >
                            {{ ucfirst($event->status) }}
                        </flux:badge>

                    </a>

                @empty

                    <div class="py-12 text-center">

                        <flux:text>
                            No upcoming events.
                        </flux:text>

                    </div>

                @endforelse

            </div>

            <div class="ple-panel-footer">

                <flux:button
                    variant="ghost"
                    icon:trailing="arrow-right"
                    :href="route('admin.events.index')"
                    wire:navigate
                >
                    View all events
                </flux:button>

            </div>

        </div>

        {{-- Recent Orders --}}

        <div class="ple-panel">

            <div class="ple-panel-header">

                <flux:heading size="lg">
                    Recent orders
                </flux:heading>

                <flux:icon.shopping-cart class="size-5 text-zinc-400" />

            </div>

            <div class="divide-y divide-zinc-100 dark:divide-zinc-700">

                @forelse ($this->recentOrders as $order)

                    <a
                        class="flex items-center justify-between gap-3 py-4"
                        href="{{ route('admin.orders.show', $order) }}"
                        wire:navigate
                    >

                        <div class="flex items-center gap-3">

                            <div class="ple-list-icon">

                                <flux:icon.shopping-cart class="size-5" />

                            </div>

                            <div>

                                <div class="font-semibold">
                                    {{ $order->buyer_name }}
                                </div>

                                <flux:text size="sm">
                                    {{ $order->event->title }}
                                </flux:text>

                                <div class="mt-1 text-xs text-zinc-400">
                                    {{ $order->created_at->format('d M Y, H:i') }}
                                </div>

                            </div>

                        </div>

                        <div class="space-y-1 text-right">

                            <div class="font-semibold tabular-nums">

                                {{ $order->currency }}
                                {{ number_format($order->total / 100, 2) }}

                            </div>

                            <flux:badge
                                :color="$order->payment_status === 'simulated'
                                    ? 'amber'
                                    : 'zinc'"
                            >
                                {{ ucfirst(str_replace(
                                    '_',
                                    ' ',
                                    $order->payment_status
                                )) }}
                            </flux:badge>

                        </div>

                    </a>

                @empty

                    <div class="py-12 text-center">

                        <flux:text>
                            No orders yet.
                        </flux:text>

                    </div>

                @endforelse

            </div>

            <div class="ple-panel-footer">

                <flux:button
                    variant="ghost"
                    icon:trailing="arrow-right"
                    :href="route('admin.orders.index')"
                    wire:navigate
                >
                    View all orders
                </flux:button>

            </div>

        </div>

    </div>

</div>