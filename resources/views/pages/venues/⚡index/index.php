<?php

use App\Models\Venue;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component
{
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('access-ticketing-admin');
    }

    #[Computed]
    public function venues()
    {
        Gate::authorize('access-ticketing-admin');

        return Venue::query()
            ->withCount(['events', 'talks'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query
                        ->where('name', 'like', "%{$this->search}%")
                        ->orWhere('address', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('name')
            ->get();
    }

    public function delete(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        $venue = Venue::findOrFail($id);

        if ($venue->events()->exists() || $venue->talks()->exists()) {
            $this->addError(
                'delete',
                __('This venue is assigned to events or talks. Remove those assignments first.')
            );

            return;
        }

        $venue->delete();

        $this->resetErrorBag('delete');

        unset($this->venues);

        session()->flash('success', __('Venue deleted.'));
    }
};