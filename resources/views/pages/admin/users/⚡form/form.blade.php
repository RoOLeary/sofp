<div class="max-w-3xl space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl">
                {{ $staff?->exists ? __('Edit user') : __('New user') }}
            </flux:heading>
            <flux:text>
                {{ __('Manage staff information and back-office access.') }}
            </flux:text>
        </div>
        <flux:button
            variant="ghost"
            icon="arrow-left"
            :href="route('admin.users.index')"
            wire:navigate
        >
            {{ __('Users') }}
        </flux:button>
    </div>
    <form wire:submit="save" class="space-y-6">

        {{-- Profile --}}
        <div class="ple-form-section space-y-5">
            <flux:heading size="lg">{{ __('Profile') }}</flux:heading>
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                @if ($avatar && !$errors->has('avatar') && !$removeAvatar)
                    <img
                        src="{{ $avatar->temporaryUrl() }}"
                        alt="New avatar preview"
                        class="size-24 shrink-0 rounded-full object-cover"
                    />
                @elseif ($staff?->avatar_url && !$removeAvatar)
                    <img
                        src="{{ $staff->avatar_url }}"
                        alt="{{ $staff->name }}"
                        class="size-24 shrink-0 rounded-full object-cover"
                    />
                @else
                    <div class="flex size-24 shrink-0 items-center justify-center
                                rounded-full bg-zinc-100 text-2xl font-semibold
                                text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                        @if ($staff?->exists)
                            {{ $staff->initials() }}
                        @else
                            <flux:icon.user class="size-10" />
                        @endif
                    </div>
                @endif
                <div class="min-w-0 flex-1 space-y-3">
                    <flux:field>
                        <flux:label>Avatar</flux:label>
                        <input
                            type="file"
                            wire:model="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-zinc-500
                                   file:mr-4 file:cursor-pointer file:rounded-lg
                                   file:border-0 file:bg-zinc-100
                                   file:px-4 file:py-2.5 file:font-medium
                                   dark:file:bg-zinc-700 dark:file:text-white"
                        />
                        <flux:description>
                            JPG, PNG or WebP. Maximum 5 MB.
                        </flux:description>
                        <flux:error name="avatar" />
                    </flux:field>
                    <div wire:loading wire:target="avatar" class="text-sm text-zinc-500">
                        Uploading avatar...
                    </div>
                    @if ($avatar && !$errors->has('avatar') && !$removeAvatar)
                        <flux:badge color="green" icon="check">
                            Ready to save
                        </flux:badge>
                    @endif
                    @if ($removeAvatar)
                        <div class="flex flex-wrap items-center gap-3">
                            <flux:text size="sm">{{ __('Avatar will be removed on save.') }}</flux:text>
                            <flux:button
                                type="button"
                                variant="ghost"
                                size="sm"
                                wire:click="cancelAvatarRemoval"
                            >
                                {{ __('Undo') }}
                            </flux:button>
                        </div>
                    @elseif ($staff?->avatar_path || $avatar)
                        <flux:button
                            type="button"
                            variant="ghost"
                            icon="trash"
                            size="sm"
                            wire:click="markAvatarForRemoval"
                            wire:loading.attr="disabled"
                            wire:target="avatar"
                        >
                            {{ __('Remove avatar') }}
                        </flux:button>
                    @endif
                </div>
            </div>
            <flux:input
                :label="__('Full name')"
                wire:model="name"
                autocomplete="name"
            />
            <flux:input
                :label="__('Email address')"
                type="email"
                wire:model="email"
                autocomplete="email"
                :disabled="$this->editingSelf"
            />
            @if ($this->editingSelf)
                <flux:text size="sm">
                    {{ __('Use your personal profile settings to change your email address.') }}
                </flux:text>
            @endif
            @if ($staff?->exists)
                <div class="flex items-center justify-between gap-3">
                    <flux:text size="sm">{{ __('Email verification') }}</flux:text>
                    @if ($staff->hasVerifiedEmail())
                        <flux:badge color="green">Verified</flux:badge>
                    @else
                        <flux:badge color="amber">Not verified</flux:badge>
                    @endif
                </div>
            @endif

            @can('manage-staff-users')
                @unless ($this->editingSelf)
                    <div class="space-y-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <flux:checkbox
                            wire:model="verifyManually"
                            :label="__('Manually verify email address')"
                        />
                        <flux:text size="sm">
                            {{ __('Super Admin only. Marks the saved email address as verified without sending a verification email. Only use for staff whose email address you trust.') }}
                        </flux:text>
                        <flux:error name="verifyManually" />
                    </div>
                @endunless
            @endcan
        </div>

        {{-- Access --}}
        <div class="ple-form-section space-y-4">
            <flux:heading size="lg">{{ __('Roles') }}</flux:heading>
            @if ($this->editingSelf)
                <div class="flex flex-wrap gap-2">
                    @foreach ($staff->getRoleNames() as $role)
                        <flux:badge>{{ str($role)->headline() }}</flux:badge>
                    @endforeach
                </div>
                <flux:text size="sm">
                    {{ __('Your own administrative roles cannot be changed here.') }}
                </flux:text>
            @else
                <flux:text size="sm">
                    {{ __('Assign existing back-office roles to this staff member.') }}
                </flux:text>
                <flux:checkbox.group wire:model="roleNames">
                    @forelse ($this->roles as $role)
                        <div wire:key="staff-role-{{ $role->id }}" class="py-2">
                            <flux:checkbox
                                :value="$role->name"
                                :label="(string) str($role->name)->headline()"
                            />
                        </div>
                    @empty
                        <flux:text>{{ __('No assignable roles have been configured yet.') }}</flux:text>
                    @endforelse
                </flux:checkbox.group>
                <flux:error name="roleNames" />
                <flux:error name="roleNames.*" />
                <flux:text size="sm">
                    {{ __('Production access also depends on the existing admin access policy.') }}
                </flux:text>
            @endif
        </div>

        {{-- Password --}}
        <div class="ple-form-section space-y-5">
            <flux:heading size="lg">
                {{ $staff?->exists ? __('Change password') : __('Set password') }}
            </flux:heading>
            @if ($staff?->exists)
                <flux:text size="sm">
                    {{ __('Leave both fields blank to keep the current password.') }}
                </flux:text>
            @endif
            <flux:input
                :label="__('New password')"
                type="password"
                wire:model="password"
                autocomplete="new-password"
            />
            <flux:input
                :label="__('Confirm password')"
                type="password"
                wire:model="password_confirmation"
                autocomplete="new-password"
            />
        </div>
        <div class="flex justify-end gap-3">
            <flux:button
                variant="ghost"
                :href="route('admin.users.index')"
                wire:navigate
            >
                {{ __('Cancel') }}
            </flux:button>
            <flux:button
                type="submit"
                variant="primary"
                icon="check"
                wire:loading.attr="disabled"
                wire:target="avatar,save"
            >
                <span wire:loading.remove wire:target="save">
                    {{ $staff?->exists ? __('Save user') : __('Create user') }}
                </span>
                <span wire:loading wire:target="save">
                    Saving...
                </span>
            </flux:button>
        </div>
    </form>
</div>
