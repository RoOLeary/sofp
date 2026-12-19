<x-layouts::app :title="__('Dashboard')">
    @if(app()->isLocal())
        <livewire:dashboard-overview />
    @else
        <flux:heading size="xl">Dashboard</flux:heading>
        <flux:text>Ticketing reporting is not enabled outside the local environment yet.</flux:text>
    @endif
</x-layouts::app>
