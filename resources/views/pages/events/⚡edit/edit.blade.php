<div class="space-y-6">

    <div>
        <flux:heading size="xl">Edit event</flux:heading>
        <flux:text>{{ $event->title }}</flux:text>
    </div>

    <livewire:forms.event-form :event="$event" />

</div>