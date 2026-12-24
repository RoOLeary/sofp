<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profile settings')] class extends Component {

    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';
    public string $email = '';

    public $avatar = null;
    public bool $removeAvatar = false;

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    private function avatarRules(): array
    {
        return [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
        ];
    }

    public function updatedAvatar(): void
    {
        $this->removeAvatar = false;

        $this->validateOnly('avatar', [
            'avatar' => $this->avatarRules(),
        ]);
    }

    public function markAvatarForRemoval(): void
    {
        $this->avatar = null;
        $this->removeAvatar = true;

        $this->resetValidation('avatar');
    }

    public function cancelAvatarChange(): void
    {
        $this->avatar = null;
        $this->removeAvatar = false;

        $this->resetValidation('avatar');
    }

    /**
     * Update the currently authenticated user's profile.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate([
            ...$this->profileRules($user->id),
            'avatar' => $this->avatarRules(),
        ]);

        unset($validated['avatar']);

        $disk = config('filesystems.media_disk', 'public');

        $oldAvatarPath = $user->avatar_path;
        $newAvatarPath = null;

        if ($this->avatar && !$this->removeAvatar) {

            try {
                $newAvatarPath = $this->avatar->store(
                    'avatars',
                    $disk
                );
            } catch (\Throwable $exception) {
                report($exception);
            }

            if (!$newAvatarPath) {
                $this->addError(
                    'avatar',
                    __('Unable to upload your profile photo.')
                );

                return;
            }
        }

        try {

            $user->fill($validated);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            if ($this->removeAvatar) {
                $user->avatar_path = null;
            } elseif ($newAvatarPath) {
                $user->avatar_path = $newAvatarPath;
            }

            if (!$user->save()) {
                throw new \RuntimeException(
                    'Unable to save profile.'
                );
            }

        } catch (\Throwable $exception) {

            if ($newAvatarPath) {
                $this->deleteAvatar($newAvatarPath);
            }

            throw $exception;
        }

        // Remove the previous managed image only after
        // the updated profile has been saved successfully.
        if (
            ($this->removeAvatar || $newAvatarPath) &&
            $oldAvatarPath &&
            $oldAvatarPath !== $user->avatar_path
        ) {
            $this->deleteAvatar($oldAvatarPath);
        }

        $this->reset(['avatar', 'removeAvatar']);

        unset(
            $this->hasUnverifiedEmail,
            $this->showDeleteUser
        );

        Flux::toast(
            variant: 'success',
            text: __('Profile updated.')
        );
    }

    private function deleteAvatar(string $path): void
    {
        if (!str_starts_with($path, 'avatars/')) {
            return;
        }

        try {

            if (!Storage::disk(
                config('filesystems.media_disk', 'public')
            )->delete($path)) {
                report(new \RuntimeException(
                    'Unable to delete obsolete avatar.'
                ));
            }

        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Send an email verification notification.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {

            $this->redirectIntended(
                default: route('dashboard', absolute: false)
            );

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail
            && !Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return !Auth::user() instanceof MustVerifyEmail
            || (
                Auth::user() instanceof MustVerifyEmail
                && Auth::user()->hasVerifiedEmail()
            );
    }

}; ?>

<section class="w-full">

    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">
        {{ __('Profile settings') }}
    </flux:heading>

    <x-pages::settings.layout
        :heading="__('Profile')"
        :subheading="__('Update your profile photo, name and email address')"
    >

        <form
            wire:submit="updateProfileInformation"
            class="my-6 w-full space-y-6"
        >

            {{-- Profile photo --}}

            <div class="space-y-4">

                <flux:heading size="lg">
                    {{ __('Profile photo') }}
                </flux:heading>

                <div class="flex flex-wrap items-center gap-5">

                    <div class="flex size-24 shrink-0 items-center
                                justify-center overflow-hidden rounded-full
                                border border-zinc-200 bg-zinc-100
                                dark:border-zinc-700 dark:bg-zinc-800">

                        @if ($avatar && !$removeAvatar && !$errors->has('avatar'))

                            <img
                                src="{{ $avatar->temporaryUrl() }}"
                                alt="{{ __('Profile photo preview') }}"
                                class="size-full object-cover"
                            />

                        @elseif (Auth::user()->avatar_url && !$removeAvatar)

                            <img
                                src="{{ Auth::user()->avatar_url }}"
                                alt="{{ Auth::user()->name }}"
                                class="size-full object-cover"
                            />

                        @else

                            <span class="text-2xl font-semibold
                                         text-zinc-500 dark:text-zinc-300">

                                {{ Auth::user()->initials() }}

                            </span>

                        @endif

                    </div>

                    <div class="min-w-0 flex-1 space-y-3">

                        <input
                            type="file"
                            wire:model="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            aria-label="{{ __('Upload profile photo') }}"
                            class="block w-full text-sm text-zinc-500
                                   file:mr-3 file:cursor-pointer
                                   file:rounded-lg file:border-0
                                   file:bg-zinc-100 file:px-4 file:py-2
                                   file:font-medium file:text-zinc-900
                                   dark:file:bg-zinc-700
                                   dark:file:text-white"
                        />

                        <flux:text size="sm">
                            {{ __('JPG, PNG or WebP. Maximum 5 MB.') }}
                        </flux:text>

                        <div
                            wire:loading
                            wire:target="avatar"
                            class="text-sm text-zinc-500"
                        >
                            {{ __('Uploading photo...') }}
                        </div>

                        <flux:error name="avatar" />

                        <div class="flex flex-wrap gap-2">

                            @if (Auth::user()->avatar_path && !$removeAvatar)

                                <flux:button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    wire:click="markAvatarForRemoval"
                                >
                                    {{ __('Remove photo') }}
                                </flux:button>

                            @endif

                            @if ($avatar || $removeAvatar)

                                <flux:button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    wire:click="cancelAvatarChange"
                                >
                                    {{ __('Undo photo change') }}
                                </flux:button>

                            @endif

                        </div>

                    </div>

                </div>

                @if ($removeAvatar)

                    <flux:text size="sm">
                        {{ __('Your profile photo will be removed when you save.') }}
                    </flux:text>

                @endif

            </div>

            <flux:separator />

            {{-- Personal information --}}

            <flux:input
                wire:model="name"
                :label="__('Name')"
                type="text"
                required
                autocomplete="name"
            />

            <div>

                <flux:input
                    wire:model="email"
                    :label="__('Email')"
                    type="email"
                    required
                    autocomplete="email"
                />

                @if ($this->hasUnverifiedEmail)

                    <div>

                        <flux:text class="mt-4">

                            {{ __('Your email address is unverified.') }}

                            <flux:link
                                class="text-sm cursor-pointer"
                                wire:click.prevent="resendVerificationNotification"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>

                        </flux:text>

                        @if (session('status') === 'verification-link-sent')

                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>

                        @endif

                    </div>

                @endif

            </div>

            <div class="flex items-center justify-end gap-4">

                <flux:button
                    variant="primary"
                    type="submit"
                    icon="check"
                    wire:loading.attr="disabled"
                    wire:target="avatar,updateProfileInformation"
                    data-test="update-profile-button"
                >
                    {{ __('Save changes') }}
                </flux:button>

            </div>

        </form>

        @if ($this->showDeleteUser)

            <livewire:pages::settings.delete-user-form />

        @endif

    </x-pages::settings.layout>

</section>