<?php
use App\Models\Ticket;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

return new class extends Component {
    use WithPagination;
    public string $search = '';
    public function mount(): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403); }
    public function updatedSearch(): void { $this->resetPage(); }
    #[Computed]
    public function tickets()
    {
        return Ticket::with('orderItem.order.event')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) =>
                $q->where('reference','like','%'.$this->search.'%')
                    ->orWhere('attendee_name','like','%'.$this->search.'%')))
            ->latest()->paginate(20);
    }
};
