<div class="space-y-6">

    {{-- Header --}}

    <div class="flex items-start justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ __('Talks & Sessions') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Manage event talks, workshops, panels and presentations.') }}
            </flux:subheading>
        </div>

        <flux:button
            variant="primary"
            icon="plus"
            :href="route('admin.talks.create')"
            wire:navigate
        >
            {{ __('New talk') }}
        </flux:button>

    </div>

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4
                    text-sm text-green-700 dark:border-green-800
                    dark:bg-green-950 dark:text-green-300">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filters --}}

    <div class="grid gap-3 md:grid-cols-3">

        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="__('Search talks or speakers...')"
        />

        <flux:select wire:model.live="eventId">
            <flux:select.option value="">
                {{ __('All events') }}
            </flux:select.option>

            @foreach ($this->events as $event)
                <flux:select.option :value="$event->id">
                    {{ $event->selectionLabel() }}
                </flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="status">
            <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
            <flux:select.option value="draft">{{ __('Draft') }}</flux:select.option>
            <flux:select.option value="published">{{ __('Published') }}</flux:select.option>
            <flux:select.option value="cancelled">{{ __('Cancelled') }}</flux:select.option>
        </flux:select>

    </div>

    {{-- Talks --}}

    <div class="overflow-x-auto rounded-xl border border-zinc-200
                dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="border-b border-zinc-200 bg-zinc-50
                          dark:border-zinc-700 dark:bg-zinc-800">

                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Talk') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Event') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Speakers') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Scheduled') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Actions') }}</th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->talks as $talk)

                    <tr
                        wire:key="talk-{{ $talk->id }}"
                        class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50"
                    >

                        <td class="px-4 py-4">
                            <a
                                href="{{ route('admin.talks.show', $talk) }}"
                                wire:navigate
                                class="font-semibold hover:underline"
                            >
                                {{ $talk->title }}
                            </a>

                            <div class="mt-1 text-xs text-zinc-500">
                                {{ str($talk->type)->headline() }}
                            </div>
                        </td>

                        <td class="px-4 py-4">
                            {{ $talk->event?->title ?? 'Unassigned' }}
                        </td>

                        <td class="px-4 py-4">
                            @forelse ($talk->speakers as $speaker)
                                <div>{{ $speaker->name }}</div>
                            @empty
                                <span class="text-zinc-400">Unassigned</span>
                            @endforelse
                        </td>

                        <td class="px-4 py-4 whitespace-nowrap">

                            @if ($talk->starts_at)
                                <div>
                                    {{ $talk->starts_at->format('d M Y') }}
                                </div>

                                <div class="text-xs text-zinc-500">
                                    {{ $talk->starts_at->format('H:i') }}
                                </div>
                            @else
                                <span class="text-zinc-400">TBC</span>
                            @endif

                        </td>

                        <td class="px-4 py-4">

                            <flux:badge
                                size="sm"
                                :color="match($talk->status) {
                                    'published' => 'green',
                                    'cancelled' => 'red',
                                    default => 'zinc',
                                }"
                            >
                                {{ __(ucfirst($talk->status)) }}
                            </flux:badge>

                        </td>

                        <td class="px-4 py-4">

                            <div class="flex justify-end gap-2">

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="pencil-square"
                                    :href="route('admin.talks.edit', $talk)"
                                    wire:navigate
                                />

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    wire:click="deleteTalk({{ $talk->id }})"
                                    wire:confirm="{{ __('Are you sure you want to delete this talk?') }}"
                                />

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-zinc-500">
                            No talks or sessions found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{ $this->talks->links() }}

</div>