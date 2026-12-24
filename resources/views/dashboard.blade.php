<x-layouts::app :title="__('Dashboard')">

    @can('access-ticketing-demo')

        <livewire:dashboard-overview />

    @else

        <flux:heading size="xl">{{ __('Dashboard') }}</flux:heading>

        <flux:text>
            {{ __('Ticketing reporting is not enabled.') }}
        </flux:text>

    @endcan

</x-layouts::app>