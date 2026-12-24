<?php


use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;

new class extends Component
{
    use WithFileUploads;

    public ?User $staff = null;
    public $avatar = null;
    public bool $removeAvatar = false;
    public bool $verifyManually = false;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public array $roleNames = [];

    public function mount(?User $user = null): void
    {
        Gate::authorize('manage-staff-users');
        if (!$user?->exists) {
            return;
        }
        $this->staff = $user;
        $this->authorizeTarget();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->roleNames = $user->getRoleNames()->values()->all();
    }

    #[Computed]
    public function editingSelf(): bool
    {
        return $this->staff?->exists
            && (string) $this->staff->getKey() === (string) auth()->id();
    }

    #[Computed]
    public function roles()
    {
        Gate::authorize('manage-staff-users');
        return Role::query()
            ->where('guard_name', 'web')
            ->where('name', '!=', 'super-admin')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function authorizeTarget(): void
    {
        Gate::authorize('manage-staff-users');
        // This form cannot change another superadmin's account.
        if (
            $this->staff?->exists
            && $this->staff->hasRole('super-admin')
            && (string) $this->staff->getKey() !== (string) auth()->id()
        ) {
            abort(403);
        }
    }

    private function avatarRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
    }

    public function updatedAvatar(): void
    {
        $this->authorizeTarget();
        $this->resetErrorBag('avatar');
        $this->validateOnly('avatar', [
            'avatar' => $this->avatarRules(),
        ]);
        if ($this->avatar) {
            $this->removeAvatar = false;
        }
    }

    public function markAvatarForRemoval(): void
    {
        $this->authorizeTarget();
        $this->reset('avatar');
        $this->resetErrorBag('avatar');
        $this->removeAvatar = true;
    }

    public function cancelAvatarRemoval(): void
    {
        $this->authorizeTarget();
        $this->removeAvatar = false;
    }

    public function save()
    {
        // Refresh the target so protection checks use current roles.
        if ($this->staff?->exists) {
            $this->staff->refresh();
        }
        $this->authorizeTarget();
        $editingSelf = $this->editingSelf;
        $creating = !$this->staff?->exists;
        $this->name = trim($this->name);
        // Self-service email changes are intentionally disabled here.
        $this->email = $editingSelf
            ? $this->staff->email
            : strtolower(trim($this->email));
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->staff?->id),
            ],
            'password' => [
                $creating ? 'required' : 'nullable',
                'string',
                'confirmed',
                Password::defaults(),
            ],
            'avatar' => $this->avatarRules(),
            'removeAvatar' => ['boolean'],
            'verifyManually' => ['boolean'],
        ];
        if (!$editingSelf) {
            $rules['roleNames'] = ['required', 'array', 'min:1'];
            $rules['roleNames.*'] = [
                'required',
                'string',
                'distinct',
                Rule::notIn(['super-admin']),
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ];
        }
        $validated = $this->validate($rules);

        // Only a verified superadmin (manage-users) may approve another account.
        if ($validated['verifyManually']) {
            Gate::authorize('manage-staff-users');
            abort_if($editingSelf, 403);
        }
        $actorId = auth()->id();
        $staff = $this->staff ?? new User();
        $oldAvatarPath = $staff->getRawOriginal('avatar_path');
        $newAvatarPath = null;
        $diskName = config('filesystems.media_disk', 'public');
        if (($this->avatar || $this->removeAvatar) && !$staff->isFillable('avatar_path')) {
            $this->addError('avatar', __('Avatar storage is not configured in the User model.'));
            return;
        }
        if ($this->avatar && !$this->removeAvatar) {
            try {
                $newAvatarPath = $this->avatar->store('avatars', $diskName);
            } catch (\Throwable $exception) {
                report($exception);
            }
            if (!$newAvatarPath) {
                $this->addError('avatar', __('Unable to upload the avatar.'));
                return;
            }
        }
        try {
            [$this->staff, $manuallyVerified] = DB::transaction(function () use ($validated, $staff, $editingSelf, $newAvatarPath, $creating) {

                $operator = User::query()->findOrFail(auth()->id());

                abort_unless(
                    $operator->hasVerifiedEmail()
                    && $operator->hasRole('super-admin')
                    && Gate::forUser($operator)->allows('manage-staff-users'),
                    403
                );

                if ($staff->exists) {
                    $staff = User::query()
                        ->lockForUpdate()
                        ->findOrFail($staff->id);

                    abort_if(
                        $staff->hasRole('super-admin')
                        && (string) $staff->id !== (string) $operator->id,
                        403
                    );
                }

                $actor = AuditActor::staff($operator);

                $previousRoles = $staff->exists
                    ? $staff->getRoleNames()->sort()->values()->all()
                    : [];

                $previouslyVerified = $staff->exists
                    && $staff->hasVerifiedEmail();

                $staff->name = $validated['name'];
                // Changing an address must not transfer its verified status.
                if (!$editingSelf && $staff->email !== $validated['email']) {
                    $staff->email = $validated['email'];
                    $staff->email_verified_at = null;
                }
                // User model's hashed password cast handles hashing.
                if (filled($validated['password'])) {
                    $staff->password = $validated['password'];
                }
                if ($newAvatarPath) {
                    $staff->avatar_path = $newAvatarPath;
                } elseif ($this->removeAvatar) {
                    $staff->avatar_path = null;
                }
                // Record field names only, never raw credentials or values.

                $changedFields = [];

                foreach ([
                    'name' => 'name',
                    'email' => 'email',
                    'password' => 'password',
                    'avatar_path' => 'avatar',
                ] as $attribute => $label) {
                    if ($staff->isDirty($attribute)) {
                        $changedFields[] = $label;
                    }
                }

                if (!$staff->save()) {
                    throw new \RuntimeException('Unable to save the user.');
                }
                if (!$editingSelf) {
                    $staff->syncRoles($validated['roleNames']);
                }
                // Verify the email address actually saved by this transaction.
                $manuallyVerified = false;
                if ($validated['verifyManually'] && !$staff->hasVerifiedEmail()) {
                    if (!$staff->markEmailAsVerified()) {
                        throw new \RuntimeException('Unable to verify the user.');
                    }
                    $manuallyVerified = true;
                }

                app(AuditService::class)->recordStaffSaved(
                    $actor,
                    $staff,
                    $creating,
                    $previousRoles,
                    $previouslyVerified,
                    $changedFields,
                    $manuallyVerified,
                );

                return [$staff, $manuallyVerified];
            });
        } catch (\Throwable $exception) {
            if ($newAvatarPath) {
                $this->deleteStoredAvatar($newAvatarPath);
            }
            throw $exception;
        }
        if (
            $oldAvatarPath
            && ($newAvatarPath || $this->removeAvatar)
            && $oldAvatarPath !== $newAvatarPath
            && str_starts_with($oldAvatarPath, 'avatars/')
        ) {
            $this->deleteStoredAvatar($oldAvatarPath);
        }
        if ($manuallyVerified) {
            Log::notice('Staff email manually verified by superadmin.', [
                'actor_user_id' => $actorId,
                'target_user_id' => $this->staff->id,
                'verified_at' => $this->staff->email_verified_at?->toIso8601String(),
            ]);
        }

        $this->reset('password', 'password_confirmation', 'avatar', 'removeAvatar', 'verifyManually');
        $message = $creating ? __('User created.') : __('User saved.');
        if ($manuallyVerified) {
            $message .= ' ' . __('Email manually verified.');
        }
        session()->flash('success', $message);
        return $this->redirectRoute('admin.users.index', navigate: true);
    }

    private function deleteStoredAvatar(string $path): void
    {
        try {
            if (!Storage::disk(config('filesystems.media_disk', 'public'))->delete($path)) {
                report(new \RuntimeException('Unable to delete an obsolete avatar.'));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
};
