<div class="space-y-8" wire:poll.10s>

    {{-- Page Header --}}

    <div class="ple-page-header flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                {{ __('Dashboard') }}
            </flux:heading>

            <div class="mt-1 flex items-center gap-2">

                <span class="size-2 rounded-full bg-green-500"></span>

                <flux:text size="sm">
                    {{ __('Local ticketing operations · Live overview') }}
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
            {{ __('Create event') }}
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
                'Confirmed orders'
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
                class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-zinc-500"
            >

                <div class="flex items-center justify-between">

                    <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                        {{ __($label) }}
                    </div>

                    <div class="flex size-10 items-center justify-center rounded-[10px] bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">

                        <flux:icon :name="$icon" class="size-5" />

                    </div>

                </div>

                <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">
                    {{ \App\Support\LocalisedFormat::number($value) }}
                </div>

                <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __($description) }}
                </div>

            </a>

        @endforeach

    </div>

    {{-- Financial and Attendance Overview --}}

    <div class="grid gap-4 md:grid-cols-2">

        <a
            href="{{ route('admin.reports.index') }}"
            wire:navigate
            class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-zinc-500"
        >

            <div class="flex items-center justify-between">

                <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                    {{ __('Simulated order value') }}
                </div>

                <div class="flex size-10 items-center justify-center rounded-[10px] bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <flux:icon.credit-card class="size-5" />
                </div>

            </div>

            <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">

                {{ \App\Support\LocalisedFormat::money($this->summary['simulated_total'], 'EUR') }}

            </div>

            <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('Test transactions · No funds collected') }}
            </div>

        </a>

        <a
            href="{{ route('admin.reports.index') }}"
            wire:navigate
            class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-zinc-500"
        >

            <div class="flex items-center justify-between">

                <div class="text-[0.8125rem] font-semibold text-zinc-500 dark:text-zinc-400">
                    {{ __('Attendance') }}
                </div>

                <div class="flex size-10 items-center justify-center rounded-[10px] bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <flux:icon.users class="size-5" />
                </div>

            </div>

            <div class="mt-3 text-[2rem] leading-[1.2] font-bold tracking-tight tabular-nums">
                {{ \App\Support\LocalisedFormat::percent($this->summary['attendance_percent']) }}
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

                {{ __(':redeemed of :total eligible tickets redeemed', [
                    'redeemed' => $this->summary['redeemed'],
                    'total' => $this->summary['redeemed'] + $this->summary['valid'],
                ]) }}

            </div>

        </a>

    </div>

    {{-- Upcoming Events and Recent Orders --}}

    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Upcoming Events --}}

        <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

            <div class="flex items-center justify-between border-b border-zinc-200 pb-4 dark:border-zinc-700">

                <flux:heading size="lg">
                    {{ __('Upcoming events') }}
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

                            <div class="flex size-[42px] shrink-0 items-center justify-center rounded-[10px] bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">

                                <flux:icon.calendar class="size-5" />

                            </div>

                            <div>

                                <div class="font-semibold">
                                    {{ $event->title }}
                                </div>

                                <flux:text size="sm">
                                    {{ $event->starts_at->copy()->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                    · {{ trans_choice(':count ticket types', $event->ticket_types_count) }}
                                </flux:text>

                            </div>

                        </div>

                        <flux:badge
                            :color="$event->status === 'published'
                                ? 'green'
                                : 'zinc'"
                        >
                            {{ __(ucfirst($event->status)) }}
                        </flux:badge>

                    </a>

                @empty

                    <div class="py-12 text-center">

                        <flux:text>
                            {{ __('No upcoming events.') }}
                        </flux:text>

                    </div>

                @endforelse

            </div>

            <div class="flex justify-end border-t border-zinc-200 pt-4 dark:border-zinc-700">

                <flux:button
                    variant="ghost"
                    icon:trailing="arrow-right"
                    :href="route('admin.events.index')"
                    wire:navigate
                >
                    {{ __('View all events') }}
                </flux:button>

            </div>

        </div>

        {{-- Recent Orders --}}

        <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-900 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

            <div class="flex items-center justify-between border-b border-zinc-200 pb-4 dark:border-zinc-700">

                <flux:heading size="lg">
                    {{ __('Recent orders') }}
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

                            <div class="flex size-[42px] shrink-0 items-center justify-center rounded-[10px] bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">

                                <flux:icon.shopping-cart class="size-5" />

                            </div>

                            <div>

                                <div class="font-semibold">
                                    {{ $order->buyer_name }}
                                </div>

                                <flux:text size="sm">
                                    {{ $order->event->title }}
                                </flux:text>

                                <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $order->created_at->copy()->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                                </div>

                            </div>

                        </div>

                        <div class="space-y-1 text-right">

                            <div class="font-semibold tabular-nums">

                                {{ \App\Support\LocalisedFormat::money($order->total, $order->currency) }}

                            </div>

                            <flux:badge
                                :color="$order->payment_status === 'simulated'
                                    ? 'amber'
                                    : 'zinc'"
                            >
                                {{ __(ucfirst(str_replace('_', ' ', $order->payment_status))) }}
                            </flux:badge>

                        </div>

                    </a>

                @empty

                    <div class="py-12 text-center">

                        <flux:text>
                            {{ __('No orders yet.') }}
                        </flux:text>

                    </div>

                @endforelse

            </div>

            <div class="flex justify-end border-t border-zinc-200 pt-4 dark:border-zinc-700">

                <flux:button
                    variant="ghost"
                    icon:trailing="arrow-right"
                    :href="route('admin.orders.index')"
                    wire:navigate
                >
                    {{ __('View all orders') }}
                </flux:button>

            </div>

        </div>

    </div>

</div>