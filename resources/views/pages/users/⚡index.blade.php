<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $name = '';
    public string $email = '';
    public string $role = 'check-in';

    private const STAFF_ROLES = [
        'admin' => 'Administrator',
        'event-manager' => 'Event Manager',
        'box-office' => 'Box Office',
        'check-in' => 'Check-in Staff',
    ];

    public function boot(): void
    {
        Gate::authorize('access-ticketing-admin');
        Gate::authorize('manage-users');

        abort_unless(
            auth()->user()->hasRole('super-admin'),
            403
        );
    }

    #[Computed]
    public function staffRoles(): array
    {
        return self::STAFF_ROLES;
    }

    #[Computed]
    public function users()
    {
        return User::query()
            ->with('roles')
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function createUser(): void
    {
        Gate::authorize('manage-users');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => [
                'required',
                Rule::in(array_keys(self::STAFF_ROLES)),
            ],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Str::random(64),
            ]);

            $user->assignRole($validated['role']);

            return $user;
        });

        $this->reset(['name', 'email', 'role']);
        $this->resetPage();

        unset($this->users);

        $this->sendSetupLink($user);
    }

    public function changeRole(int $userId, string $role): void
    {
        Gate::authorize('manage-users');

        abort_unless(
            array_key_exists($role, self::STAFF_ROLES),
            422
        );

        $user = User::findOrFail($userId);

        abort_if(
            $user->id === auth()->id()
                || $user->hasRole('super-admin'),
            403
        );

        $user->syncRoles([$role]);

        unset($this->users);

        session()->flash('status', 'User role updated.');
    }

    public function resendInvitation(int $userId): void
    {
        Gate::authorize('manage-users');

        $user = User::findOrFail($userId);

        abort_if($user->hasRole('super-admin'), 403);

        abort_unless(
            $user->hasAnyRole(array_keys(self::STAFF_ROLES)),
            403
        );

        $this->sendSetupLink($user);
    }

    private function sendSetupLink(User $user): void
    {
        try {
            $status = Password::sendResetLink([
                'email' => $user->email,
            ]);

            session()->flash(
                'status',
                $status === Password::ResetLinkSent
                    ? 'Password setup link sent.'
                    : 'Account saved. '.trans($status)
            );
        } catch (\Throwable $exception) {
            report($exception);

            session()->flash(
                'status',
                'Account saved, but email delivery failed.'
            );
        }
    }
};

?>

<div class="space-y-6">

    {{-- Page Heading --}}

    <div>
        <flux:heading size="xl">Users</flux:heading>
        <flux:text>
            Manage administrators and staff accounts.
        </flux:text>
    </div>

    @if (session()->has('status'))
        <div class="rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700">
            {{ session('status') }}
        </div>
    @endif

    {{-- Create User --}}

    <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">

        <flux:heading size="lg">
            Add user
        </flux:heading>

        <flux:text>
            The new user will receive a link to set their password.
        </flux:text>

        <form wire:submit="createUser" class="space-y-4">

            <div class="grid gap-4 md:grid-cols-3">

                <flux:input
                    label="Full name"
                    wire:model="name"
                    required
                />

                <flux:input
                    type="email"
                    label="Email address"
                    wire:model="email"
                    required
                />

                <flux:select
                    label="Role"
                    wire:model="role"
                >
                    @foreach ($this->staffRoles as $value => $label)
                        <flux:select.option :value="$value">
                            {{ $label }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

            </div>

            <div class="flex justify-end">
                <flux:button
                    type="submit"
                    variant="primary"
                    icon="plus"
                >
                    Create user
                </flux:button>
            </div>

        </form>

    </div>

    {{-- Search --}}

    <div class="max-w-sm">
        <flux:input
            icon="magnifying-glass"
            placeholder="Search users..."
            wire:model.live.debounce.300ms="search"
        />
    </div>

    {{-- Users Table --}}

    <div class="overflow-x-auto rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="p-4">Name</th>
                    <th class="p-4">Email</th>
                    <th class="p-4">Role</th>
                    <th class="p-4">Email verification</th>
                    <th class="p-4"></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200
                          dark:divide-zinc-700">

                @forelse ($this->users as $user)

                    <tr wire:key="user-{{ $user->id }}">

                        <td class="p-4">
                            <div class="flex items-center gap-3">

                                <flux:avatar
                                    :name="$user->name"
                                    :initials="$user->initials()"
                                />

                                <div>
                                    <div class="font-medium">
                                        {{ $user->name }}
                                    </div>

                                    @if ($user->id === auth()->id())
                                        <flux:text size="sm">
                                            You
                                        </flux:text>
                                    @endif
                                </div>

                            </div>
                        </td>

                        <td class="p-4">
                            {{ $user->email }}
                        </td>

                        <td class="p-4">

                            @if ($user->hasRole('super-admin'))

                                <flux:badge color="red">
                                    Super Admin
                                </flux:badge>

                            @elseif ($user->id === auth()->id())

                                {{ $user->roles->pluck('name')->join(', ') }}

                            @else

                                <select
                                    class="rounded-lg border border-zinc-200 bg-transparent px-3 py-2 text-sm dark:border-zinc-700"
                                    aria-label="Assign staff role"
                                    wire:change="changeRole({{ $user->id }}, $event.target.value)"
                                >
                                    <option value="" disabled
                                        @selected($user->roles->isEmpty())>
                                        Select role
                                    </option>

                                    @foreach ($this->staffRoles as $value => $label)
                                        <option
                                            value="{{ $value }}"
                                            @selected($user->hasRole($value))
                                        >
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>

                            @endif

                        </td>

                        <td class="p-4">
                            <flux:badge
                                :color="$user->email_verified_at ? 'green' : 'amber'"
                            >
                                {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                            </flux:badge>
                        </td>

                        <td class="p-4 text-right">

                            @if ($user->hasAnyRole(array_keys($this->staffRoles)) && !$user->hasRole('super-admin'))
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="envelope"
                                    wire:click="resendInvitation({{ $user->id }})"
                                >
                                    Send setup link
                                </flux:button>
                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5"
                            class="p-12 text-center text-zinc-500">
                            No users found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->users->links() }}

</div>