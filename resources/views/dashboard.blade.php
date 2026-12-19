<x-layouts::app :title="__('Dashboard')">

    @can('access-ticketing-demo')

        <livewire:dashboard-overview />

    @else

        <flux:heading size="xl">Dashboard</flux:heading>

        <flux:text>
            Ticketing reporting is not enabled.
        </flux:text>

    @endcan

</x-layouts::app>