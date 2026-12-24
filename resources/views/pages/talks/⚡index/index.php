<?php

use App\Models\Event;
use App\Models\Talk;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $eventId = '';
    public string $status = '';

    public function mount(): void
    {
        Gate::authorize('access-ticketing-admin');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedEventId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function events()
    {
        return Event::query()
            ->with('venueRecord')
            ->orderBy('title')
            ->orderBy('starts_at')
            ->get([
                'id',
                'title',
                'starts_at',
                'venue',
                'venue_id',
            ]);
    }

    #[Computed]
    public function talks()
    {
        return Talk::query()
            ->with(['event', 'speakers'])
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query
                        ->where('title', 'like', '%' . $this->search . '%')
                        ->orWhereHas('speakers', function ($query) {
                            $query->where(
                                'name',
                                'like',
                                '%' . $this->search . '%'
                            );
                        });
                });
            })
            ->when($this->eventId, fn ($query) =>
                $query->where('event_id', $this->eventId)
            )
            ->when($this->status, fn ($query) =>
                $query->where('status', $this->status)
            )
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function deleteTalk(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        Talk::findOrFail($id)->delete();

        unset($this->talks);

        session()->flash('success', __('Talk deleted successfully.'));
    }
};