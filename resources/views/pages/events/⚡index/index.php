<?php

use App\Models\Event;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function events()
    {
        return Event::query()
            ->with('category')
            ->withCount('ticketTypes')
            ->when($this->search, function ($query) {
                $query->where(
                    'title',
                    'like',
                    '%' . $this->search . '%'
                );
            })
            ->orderByDesc('starts_at')
            ->paginate(15);
    }
};