<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        @include('partials.head')
    </head>

    <body class="ple-admin min-h-screen">

        {{-- Administration Sidebar --}}

        <flux:sidebar
            sticky
            collapsible
            class="dark ple-sidebar border-e border-zinc-800
            bg-zinc-900! dark:bg-zinc-900! text-zinc-200"
        >

            <flux:sidebar.header class="mb-0 pb-3 border-b border-zinc-700">

                <x-app-logo
                    :sidebar="true"
                    href="{{ route('dashboard') }}"
                    class="w-15 h-10
    in-data-flux-sidebar-collapsed-desktop:w-10
    in-data-flux-sidebar-collapsed-desktop:h-auto
    shrink-0"
                    wire:navigate
                />

                <a
                href="{{ route('dashboard') }}"
                wire:navigate
                aria-label="{{ __('Plé dashboard') }}" data-ple-collapsed-brand
                class="hidden
                    in-data-flux-sidebar-collapsed-desktop:flex
                    size-10 shrink-0 items-center justify-center
                    text-2xl font-black tracking-tighter text-[#e85b3f]"
            >
                P.
            </a>

                <flux:sidebar.collapse
                    class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2"
                />

            </flux:sidebar.header>

            <flux:sidebar.nav class="gap-1">

                {{-- Platform --}}

                <div class="ple-nav-heading mt-0! pt-0!">
                    {{ __('Platform') }}
                </div>

                <flux:sidebar.item
                    icon="home"
                    :tooltip="__('Dashboard')"
                    :href="route('dashboard')"
                    :current="request()->routeIs('dashboard')"
                    wire:navigate
                >
                    {{ __('Dashboard') }}
                </flux:sidebar.item>

                {{-- Event Management --}}

                <div class="ple-nav-heading">
                    {{ __('Event Management') }}
                </div>

                <flux:sidebar.item
                    icon="calendar"
                    :tooltip="__('Events')"
                    :href="route('admin.events.index')"
                    :current="request()->routeIs('admin.events.*')"
                    wire:navigate
                >
                    {{ __('Events') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="photo"
                    :tooltip="__('Media library')"
                    :href="route('admin.media.index')"
                    :current="request()->routeIs('admin.media.*')"
                    wire:navigate
                >
                    {{ __('Media library') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="tag"
                    :tooltip="__('Categories')"
                    :href="route('admin.categories.index')"
                    :current="request()->routeIs('admin.categories.*')"
                    wire:navigate
                >
                    {{ __('Categories') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="rectangle-stack"
                    :tooltip="__('Ticket Types')"
                    :href="route('admin.ticket-types.index')"
                    :current="request()->routeIs('admin.ticket-types.*')"
                    wire:navigate
                >
                    {{ __('Ticket Types') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="microphone"
                    :href="route('admin.speakers.index')"
                    :current="request()->routeIs(
                        'admin.speakers.*',
                        'admin.speaker-categories.*'
                    )"
                    wire:navigate
                >
                    {{ __('Speakers') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="presentation-chart-bar"
                    :tooltip="__('Talks & Sessions')"
                    :href="route('admin.talks.index')"
                    :current="request()->routeIs('admin.talks.*')"
                    wire:navigate
                >
                    {{ __('Talks & Sessions') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="map-pin"
                    :tooltip="__('Venues')"
                    :href="route('admin.venues.index')"
                    :current="request()->routeIs('admin.venues.*')"
                    wire:navigate
                >
                    {{ __('Venues') }}
                </flux:sidebar.item>

                {{-- Sales & Operations --}}

                <div class="ple-nav-heading">
                    {{ __('Sales & Operations') }}
                </div>

                <flux:sidebar.item
                    icon="shopping-cart"
                    :tooltip="__('Orders')"
                    :href="route('admin.orders.index')"
                    :current="request()->routeIs('admin.orders.*')"
                    wire:navigate
                >
                    {{ __('Orders') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="ticket"
                    :tooltip="__('Issued Tickets')"
                    :href="route('admin.tickets.index')"
                    :current="request()->routeIs('admin.tickets.*')"
                    wire:navigate
                >
                    {{ __('Issued Tickets') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="users"
                    :tooltip="__('Customers')"
                    :href="route('admin.customers.index')"
                    :current="request()->routeIs('admin.customers.*')"
                    wire:navigate
                >
                    {{ __('Customers') }}
                </flux:sidebar.item>

                {{-- Admission --}}

                <div class="ple-nav-heading">
                    {{ __('Admission') }}
                </div>

                <flux:sidebar.item
                    icon="check-circle"
                    :tooltip="__('Check-ins')"
                    :href="route('admin.check-ins.index')"
                    :current="request()->routeIs('admin.check-ins.*')"
                    wire:navigate
                >
                    {{ __('Check-ins') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="qr-code"
                    :tooltip="__('Ticket Scanner')"
                    :href="route('admin.scanner')"
                    :current="request()->routeIs('admin.scanner')"
                    wire:navigate
                >
                    {{ __('Ticket Scanner') }}
                </flux:sidebar.item>

                {{-- Finance --}}

                <div class="ple-nav-heading">
                    {{ __('Finance') }}
                </div>

                <flux:sidebar.item
                    icon="credit-card"
                    :tooltip="__('Payments')"
                    :href="route('admin.payments.index')"
                    :current="request()->routeIs('admin.payments.*')"
                    wire:navigate
                >
                    {{ __('Payments') }}
                </flux:sidebar.item>

                <flux:sidebar.item
                    icon="chart-bar"
                    :tooltip="__('Reporting')"
                    :href="route('admin.reports.index')"
                    :current="request()->routeIs('admin.reports.*')"
                    wire:navigate
                >
                    {{ __('Reporting') }}
                </flux:sidebar.item>

                {{-- Administration --}}

                <div class="ple-nav-heading">
                    {{ __('Administration') }}
                </div>

                <flux:sidebar.item
                    icon="cog"
                    :tooltip="__('Settings')"
                    :href="route('profile.edit')"
                    :current="request()->routeIs('profile.edit')"
                    wire:navigate
                >
                    {{ __('Settings') }}
                </flux:sidebar.item>

                @can('manage-staff-users')
                <flux:sidebar.item
                    icon="users"
                    :tooltip="__('Users')"
                    :href="route('admin.users.index')"
                    :current="request()->routeIs('admin.users.*')"
                    wire:navigate
                >
                    {{ __('Users') }}
                </flux:sidebar.item>
                @endcan

                @if (auth()->user()?->hasRole('super-admin'))
                    @can('access-audit-log')
                        <flux:sidebar.item
                            icon="clipboard-document-list"
                            :tooltip="__('Audit log')"
                            :href="route('admin.audit-logs.index')"
                            :current="request()->routeIs('admin.audit-logs.*')"
                            wire:navigate
                        >
                            {{ __('Audit log') }}
                        </flux:sidebar.item>
                    @endcan
                @endif

            </flux:sidebar.nav>

            <flux:spacer />

            {{-- Desktop User Menu --}}

            <div class="mt-4 border-t border-zinc-700 pt-4">

                <x-desktop-user-menu
                    class="hidden lg:block"
                    :name="auth()->user()->name"
                />

            </div>

        </flux:sidebar>

        {{-- Mobile Header --}}

        <flux:header
            class="lg:hidden bg-white border-b border-zinc-200
                   dark:bg-zinc-900 dark:border-zinc-700"
        >

            <flux:sidebar.toggle
                class="lg:hidden"
                icon="bars-2"
                inset="left"
            />

            <x-app-logo
                href="{{ route('dashboard') }}"
                wire:navigate
            />

            <flux:spacer />

            <flux:dropdown position="top" align="end">

                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>

                    <flux:menu.radio.group>

                        <div class="p-0 text-sm font-normal">

                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">

                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">

                                    <flux:heading class="truncate">
                                        {{ auth()->user()->name }}
                                    </flux:heading>

                                    <flux:text class="truncate">
                                        {{ auth()->user()->email }}
                                    </flux:text>

                                </div>

                            </div>

                        </div>

                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>

                        <flux:menu.item
                            :href="route('profile.edit')"
                            icon="cog"
                            wire:navigate
                        >
                            {{ __('Settings') }}
                        </flux:menu.item>

                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        class="w-full"
                    >

                        @csrf

                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>

                    </form>

                </flux:menu>

            </flux:dropdown>

        </flux:header>

        {{-- Main Application Content --}}

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts

    </body>

</html>