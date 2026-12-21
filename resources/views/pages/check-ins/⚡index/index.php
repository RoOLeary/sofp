<?php
use App\Models\CheckIn;
use App\Models\Event;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

return new class extends Component {
    use WithPagination;
    public string $eventId = '';
    public function mount(): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'),403); }
    public function updatedEventId(): void { $this->resetPage(); }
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
    public function checkIns()
    {
        return CheckIn::with('event','ticket.orderItem','operator')
            ->when($this->eventId !== '', fn ($q) => $q->where('event_id',(int)$this->eventId))
            ->latest('checked_in_at')->paginate(20);
    }
};
