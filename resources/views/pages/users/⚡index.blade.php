<div class="space-y-6">

    <div class="flex flex-wrap items-start justify-between gap-4">

        <div>
            <flux:heading size="xl">{{ __('Users') }}</flux:heading>

            <flux:subheading>
                {{ __('Manage staff accounts and back-office access.') }}
            </flux:subheading>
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

    @if (session()->has('success'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4
                                 text-sm text-green-800 dark:border-green-800
                                 dark:bg-green-950 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="max-w-sm">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="__('Search name or email...')"
            aria-label="{{ __('Search users') }}"
        />
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200
                dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="border-b border-zinc-200 bg-zinc-50
                          text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900">

                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Email') }}</th>
                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Roles') }}</th>
                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Email status') }}</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Actions') }}</th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->users as $user)

                    @php
                        $editable = !$user->hasRole('super-admin')
                            || (string) $user->getKey() === (string) auth()->id();
                    @endphp

                    <tr wire:key="staff-user-{{ $user->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">

                        <td class="whitespace-nowrap px-4 py-3">

                            <div class="flex items-center gap-3">

                                @if ($user->avatar_url)

                                    <img
                                        src="{{ $user->avatar_url }}"
                                        alt=""
                                        class="size-10 shrink-0 rounded-full object-cover"
                                    />

                                @else

                                    <div class="flex size-10 shrink-0 items-center justify-center
                                                rounded-full bg-zinc-100 text-xs font-semibold
                                                text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                        {{ $user->initials() }}
                                    </div>

                                @endif

                                <div>

                                    @if ($editable)

                                        <a
                                            href="{{ route('admin.users.edit', $user) }}"
                                            wire:navigate
                                            class="font-semibold text-zinc-900 hover:text-[#e85b3f]
                                                   hover:underline dark:text-white
                                                   dark:hover:text-[#e85b3f]"
                                        >
                                            {{ $user->name }}
                                        </a>

                                    @else

                                        <span class="font-semibold">{{ $user->name }}</span>

                                    @endif

                                    @if ((string) $user->getKey() === (string) auth()->id())
                                        <div class="text-xs text-zinc-500">You</div>
                                    @endif

                                </div>

                            </div>

                        </td>

                        <td class="px-4 py-3 text-zinc-500">
                            {{ $user->email }}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($user->getRoleNames() as $role)
                                    <flux:badge size="sm">
                                        {{ str($role)->headline() }}
                                    </flux:badge>
                                @empty
                                    <flux:text size="sm">{{ __('No role') }}</flux:text>
                                @endforelse
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($user->hasVerifiedEmail())
                                <flux:badge color="green">Verified</flux:badge>
                            @else
                                <flux:badge color="amber">Not verified</flux:badge>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-right">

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

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="p-8 text-center text-zinc-500">
                            No users found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->users->links() }}

</div>
