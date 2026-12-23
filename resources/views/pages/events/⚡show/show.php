<?php

use App\Models\Event;
use App\Services\Reporting\ReportingService;
use App\Services\Ticketing\InventoryService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Event $event;

    public function mount(Event $event): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->event = $event->load('venueRecord');
    }

    #[Computed]
    public function dashboard(): array
    {
        Gate::authorize('access-ticketing-admin');

        $reporting = app(ReportingService::class);
        $inventory = app(InventoryService::class);

        $event = Event::query()
            ->with('venueRecord')
            ->findOrFail($this->event->id);

        $overview = $reporting->overview($event->id);
        $ticketTypes = $reporting->ticketTypes($event->id);

        $used = $inventory->eventUsed($event);
        $capacity = $event->capacity;

        $talks = $event->talks()
            ->with('speakers')
            ->orderBy('starts_at')
            ->get();

        $speakers = $talks
            ->flatMap(fn ($talk) => $talk->speakers)
            ->unique('id')
            ->values();

        return [
            'event' => $event,
            'overview' => $overview,
            'ticketTypes' => $ticketTypes,

            'capacity' => $capacity,
            'used' => $used,

            'remaining' => $capacity !== null
                ? max(0, $capacity - $used)
                : null,

            'capacityPercent' => $capacity > 0
                ? round($used * 100 / $capacity, 1)
                : null,

            'talks' => $talks,
            'speakers' => $speakers,

            'talkCount' => $talks->count(),
            'speakerCount' => $speakers->count(),
            'ticketTypeCount' => $ticketTypes->count(),
        ];
    }
};
