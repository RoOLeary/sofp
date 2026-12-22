<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('manage-staff-users');
    }

    public function updatedSearch(): void
    {
        Gate::authorize('manage-staff-users');

        $this->resetPage();
    }

    #[Computed]
    public function users()
    {
        Gate::authorize('manage-staff-users');

        $search = trim($this->search);

        return User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20);
    }
};
