<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ __('Venues') }}
            </flux:heading>

            <flux:text>
                {{ __('Manage event locations and visitor information.') }}
            </flux:text>
        </div>

        <flux:button
            variant="primary"
            icon="plus"
            :href="route('admin.venues.create')"
            wire:navigate
        >
            {{ __('New venue') }}
        </flux:button>

    </div>

    @error('delete')
        <div class="rounded-lg border border-red-200
                    bg-red-50 p-4 text-sm text-red-700
                    dark:border-red-900 dark:bg-red-950
                    dark:text-red-300">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-xl border border-zinc-200
                dark:border-zinc-700 overflow-hidden">

        <div class="border-b border-zinc-200 p-4
                    dark:border-zinc-700">

            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                :placeholder="__('Search venues...')"
                class="max-w-sm"
            />

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm">

                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="p-4">{{ __('Venue') }}</th>
                        <th class="p-4">{{ __('Direct Events') }}</th>
                        <th class="p-4">{{ __('Direct Talks') }}</th>
                        <th class="p-4">{{ __('Location data') }}</th>
                        <th class="p-4 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200
                              dark:divide-zinc-700">

                    @forelse ($this->venues as $venue)

                        <tr
                            wire:key="venue-{{ $venue->id }}"
                            class="hover:bg-zinc-50 dark:hover:bg-zinc-800"
                        >

                            <td class="p-4">
                                <div class="flex items-center gap-3">

                                    <div class="flex size-12 shrink-0
                                                items-center justify-center
                                                rounded-xl bg-zinc-100
                                                dark:bg-zinc-800">
                                        <flux:icon.map-pin class="size-6" />
                                    </div>

                                    <div>
                                        <a
                                            href="{{ route('admin.venues.show', $venue) }}"
                                            wire:navigate
                                            class="font-semibold hover:underline"
                                        >
                                            {{ $venue->name }}
                                        </a>

                                        <flux:text size="sm">
                                            {{ $venue->address ?: 'No address configured' }}
                                        </flux:text>
                                    </div>

                                </div>
                            </td>

                            <td class="p-4">
                                {{ $venue->events_count }}
                            </td>

                            <td class="p-4">
                                {{ $venue->talks_count }}
                            </td>

                            <td class="p-4">

                                @if (
                                    $venue->latitude !== null &&
                                    $venue->longitude !== null
                                )
                                    <flux:badge color="green">
                                        Coordinates set
                                    </flux:badge>
                                @else
                                    <flux:badge color="zinc">
                                        Not configured
                                    </flux:badge>
                                @endif

                            </td>

                            <td class="p-4">
                                <div class="flex justify-end gap-2">

                                    <flux:button
                                        size="sm"
                                        icon="eye"
                                        :href="route('admin.venues.show', $venue)"
                                        wire:navigate
                                    >
                                        {{ __('View') }}
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        icon="pencil-square"
                                        :href="route('admin.venues.edit', $venue)"
                                        wire:navigate
                                    >
                                        {{ __('Edit') }}
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        wire:click="delete({{ $venue->id }})"
                                        wire:confirm="{{ __('Delete this venue?') }}"
                                        aria-label="{{ __('Delete venue') }}"
                                    />

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <flux:text>
                                    {{ __('No venues found.') }}
                                </flux:text>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>