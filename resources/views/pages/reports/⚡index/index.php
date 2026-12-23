<?php
use App\Models\Event;
use App\Services\Reporting\ReportingService;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component {
    public string $eventId = '';
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::authorize(
            'access-ticketing-demo'
        );
    }
    #[Computed]
    public function events()
    {
        return Event::query()
            ->with('venueRecord')
            ->orderBy('title')
            ->orderBy('starts_at')
            ->get();
    }
    #[Computed]
    public function summary() { return app(ReportingService::class)->overview($this->eventId !== '' ? (int)$this->eventId : null); }
    #[Computed]
    public function ticketTypes() { return app(ReportingService::class)->ticketTypes($this->eventId !== '' ? (int)$this->eventId : null); }
};
