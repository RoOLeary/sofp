<div class="space-y-6">
    @if (session('staff_deleted'))
        <div role="status" class="rounded-lg bg-green-50 p-4 text-green-700">
            {{ session('staff_deleted') }}
        </div>
    @endif


    <div class="flex items-center justify-between">

        <div>
            <flux:heading size="xl">{{ __('Users') }}</flux:heading>

            <flux:text>
                {{ __('Manage staff accounts and back-office access.') }}
            </flux:text>
        </div>

        <flux:button
            variant="primary"
            icon="plus"
            :href="route('admin.users.create')"
            wire:navigate
        >
            {{ __('New user') }}
        </flux:button>

    </div>

    <div class="max-w-sm">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="__('Search users...')"
        />
    </div>

    <div class="overflow-x-auto rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="p-4">{{ __('Name') }}</th>
                    <th class="p-4">{{ __('Email') }}</th>
                    <th class="p-4">{{ __('Roles') }}</th>
                    <th class="p-4">{{ __('Email status') }}</th>
                    <th class="p-4"></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->users as $user)

                    @php
                        $editable = !$user->hasRole('super-admin')
                            || (string) $user->id === (string) auth()->id();
                    @endphp

                    <tr wire:key="user-{{ $user->id }}">

                        <td class="p-4">

                            <div class="flex items-center gap-3">

                                @if ($user->avatar_url)

                                    <img
                                        src="{{ $user->avatar_url }}"
                                        alt=""
                                        class="size-10 rounded-full object-cover"
                                    />

                                @else

                                    <flux:avatar :name="$user->name" />

                                @endif

                                @if ($editable)

                                    <a
                                        href="{{ route('admin.users.edit', $user) }}"
                                        wire:navigate
                                        class="font-semibold hover:text-[#e85b3f]
                                               hover:underline"
                                    >
                                        {{ $user->name }}
                                    </a>

                                @else

                                    <span class="font-semibold">
                                        {{ $user->name }}
                                    </span>

                                @endif

                            </div>

                        </td>

                        <td class="p-4 text-zinc-500">
                            {{ $user->email }}
                        </td>

                        <td class="p-4">

                            <div class="flex flex-wrap gap-1">

                                @foreach ($user->getRoleNames() as $role)

                                    <flux:badge>
                                        {{ str($role)->headline() }}
                                    </flux:badge>

                                @endforeach

                            </div>

                        </td>

                        <td class="p-4">

                            @if ($user->hasVerifiedEmail())

                                <flux:badge color="green">
                                    Verified
                                </flux:badge>

                            @else

                                <flux:badge color="amber">
                                    Unverified
                                </flux:badge>

                            @endif

                        </td>

                        <td class="p-4 text-right">

                            @if ($editable)

                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    icon="pencil-square"
                                    :href="route('admin.users.edit', $user)"
                                    wire:navigate
                                    aria-label="{{ __('Edit user') }}"
                                />

                            @endif
                            @if (!$user->hasRole('super-admin')
                                && (string) $user->id !== (string) auth()->id())
                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    icon="trash"
                                    class="text-red-600"
                                    wire:click="deleteUser({{ $user->id }})"
                                    wire:confirm="{{ __('Permanently delete this staff account?') }}"
                                    aria-label="{{ __('Delete user') }}"
                                />
                            @endif


                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="p-8 text-center">
                            No users found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->users->links() }}

</div>
