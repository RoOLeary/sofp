<?php

use App\Models\Speaker;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component
{
    public string $search = '';
    public string $statusFilter = '';

    public string $featuredFilter = '';

    public function mount(): void
    {
        Gate::authorize('access-ticketing-admin');
    }

    #[Computed]
    public function speakers()
    {
        Gate::authorize('access-ticketing-admin');

        return Speaker::query()
            ->with('category')
            ->withCount('events')
            ->when($this->search !== '', function ($query) {

                $query->where(function ($query) {
                    $query->where('name', 'like', "%{$this->search}%")
                        ->orWhere('role', 'like', "%{$this->search}%");
                });

            })
            ->when($this->statusFilter !== '', function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->when($this->featuredFilter !== '', function ($query) {
                $query->where(
                    'is_featured',
                    $this->featuredFilter === '1'
                );
            })
            ->orderBy('name')
            ->get();
    }

    public function delete(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        Speaker::findOrFail($id)->delete();

        unset($this->speakers);
    }
};