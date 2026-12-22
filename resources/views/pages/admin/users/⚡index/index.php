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
        $this->resetPage();
    }

    public function deleteUser(int $id): void
    {
        Gate::authorize('manage-staff-users');

        \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $user = User::query()->lockForUpdate()->findOrFail($id);

            abort_if(
                (string) $user->id === (string) auth()->id()
                    || $user->hasRole('super-admin'),
                403,
                'This account cannot be deleted.'
            );

            $user->delete();
        });

        \Illuminate\Support\Facades\Log::notice(
            'Staff user deleted',
            ['actor_id' => auth()->id(), 'deleted_user_id' => $id]
        );

        unset($this->users);
        $this->resetPage();

        session()->flash('staff_deleted', 'Staff account deleted.');
    }

    #[Computed]
    public function users()
    {
        Gate::authorize('manage-staff-users');

        return User::query()
            ->with('roles')
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(20);
    }
};
