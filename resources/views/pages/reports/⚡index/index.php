<?php
use App\Models\Event;
use App\Services\Reporting\ReportingService;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component {
    public string $eventId = '';
    public function mount(): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'),403); }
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
