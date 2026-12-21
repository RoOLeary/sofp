<?php
use App\Models\Event;
use App\Services\Ticketing\RedemptionService;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component {
    public string $eventId = '';
    public string $credential = '';
    public array $result = [];
    public function mount(): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'),403); }
    #[Computed]
    public function events()
    {
        return Event::query()
            ->with('venueRecord')
            ->whereIn('status', ['draft', 'published'])
            ->orderBy('title')
            ->orderBy('starts_at')
            ->get();
    }
    public function updatedEventId(): void { $this->result = []; $this->credential = ''; }
    public function redeem(string $credential, string $method = 'camera'): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo') && auth()->check(),403);
        $this->validate(['eventId'=>'required|integer|exists:events,id']);
        if (strlen($credential) > 128 || !in_array($method,['camera','manual'],true)) {
            $this->result = ['ok'=>false,'message'=>'Invalid ticket credential.'];
            return;
        }
        $this->result = app(RedemptionService::class)
            ->redeem((int)$this->eventId, $credential, (int)auth()->id(), $method);
        $this->credential = '';
    }
    public function manual(): void
    {
        $this->validate(['credential'=>'required|string|max:128']);
        $this->redeem($this->credential, 'manual');
    }
};
