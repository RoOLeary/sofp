<div class="space-y-6">

    <div class="flex flex-wrap items-center
                justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ __('Speakers') }}
            </flux:heading>

            <flux:text>
                {{ __('Manage speakers and their event appearances.') }}
            </flux:text>
        </div>

        <div class="flex gap-2">

            <flux:button
                icon="tag"
                :href="route('admin.speaker-categories.index')"
                wire:navigate
            >
                {{ __('Categories') }}
            </flux:button>

            <flux:button
                variant="primary"
                icon="plus"
                :href="route('admin.speakers.create')"
                wire:navigate
            >
                {{ __('New speaker') }}
            </flux:button>

        </div>

    </div>

    <div class="rounded-xl border border-zinc-200
                dark:border-zinc-700 overflow-hidden">

        <div class="border-b border-zinc-200 p-4
                    dark:border-zinc-700">

            <div class="flex flex-wrap items-center gap-3">

                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    :placeholder="__('Search speakers...')"
                    class="max-w-sm"
                />

                <flux:select
                    wire:model.live="statusFilter"
                    class="max-w-40"
                >
                    <flux:select.option value="">
                        {{ __('All statuses') }}
                    </flux:select.option>

                    <flux:select.option value="published">
                        {{ __('Published') }}
                    </flux:select.option>

                    <flux:select.option value="draft">
                        {{ __('Draft') }}
                    </flux:select.option>

                    <flux:select.option value="private">
                        {{ __('Private') }}
                    </flux:select.option>
                </flux:select>

                <flux:select
                    wire:model.live="featuredFilter"
                    class="max-w-40"
                >
                    <flux:select.option value="">
                        {{ __('All speakers') }}
                    </flux:select.option>

                    <flux:select.option value="1">
                        {{ __('Featured') }}
                    </flux:select.option>

                    <flux:select.option value="0">
                        {{ __('Not featured') }}
                    </flux:select.option>
                </flux:select>

            </div>

        </div>

        <div class="overflow-x-auto">
            
            <table class="w-full text-left text-sm">

                <thead class="bg-zinc-50 dark:bg-zinc-900">

                    <tr>
                        <th class="p-4">{{ __('Speaker') }}</th>
                        <th class="p-4">{{ __('Category') }}</th>
                        <th class="p-4">{{ __('Events') }}</th>
                        <th class="p-4 text-right">{{ __('Actions') }}</th>
                    </tr>

                </thead>

                <tbody class="divide-y divide-zinc-200
                              dark:divide-zinc-700">

                    @forelse ($this->speakers as $speaker)

                        <tr wire:key="speaker-{{ $speaker->id }}"
                            class="hover:bg-zinc-50 dark:hover:bg-zinc-800">

                            <td class="p-4">

                                <div class="flex items-center gap-3">

                                    @if ($speaker->image_url)

                                        <img
                                            src="{{ $speaker->image_url }}"
                                            alt="{{ $speaker->name }}"
                                            class="size-12 rounded-lg object-cover"
                                        />

                                    @else

                                        <flux:avatar
                                            :name="$speaker->name"
                                        />

                                    @endif

                                    <div>

                                        <a
                                            href="{{ route('admin.speakers.edit', $speaker) }}"
                                            wire:navigate
                                            class="font-semibold hover:underline"
                                        >
                                            {{ $speaker->name }}
                                        </a>

                                        <flux:text size="sm">
                                            {{ $speaker->role }}
                                        </flux:text>

                                        <div class="mt-2 flex flex-wrap gap-1">

                                            <flux:badge
                                                size="sm"
                                                :color="match ($speaker->status) {
                                                    'published' => 'green',
                                                    'private' => 'red',
                                                    default => 'zinc',
                                                }"
                                            >
                                                {{ __(ucfirst($speaker->status)) }}
                                            </flux:badge>

                                            @if ($speaker->is_featured)
                                                <flux:badge size="sm" color="amber" icon="star">
                                                    Featured
                                                </flux:badge>
                                            @endif

                                        </div>
                                    </div>

                                </div>

                            </td>

                            <td class="p-4">

                                @if ($speaker->category)

                                    <flux:badge>
                                        {{ $speaker->category->name }}
                                    </flux:badge>

                                @else
                                    —
                                @endif

                            </td>

                            <td class="p-4">
                                {{ $speaker->talks
                                    ->pluck('event_id')
                                    ->filter()
                                    ->unique()
                                    ->count() }}
                            </td>

                            <td class="p-4">

                                <div class="flex justify-end gap-2">

                                    <flux:button
                                        size="sm"
                                        icon="pencil-square"
                                        :href="route('admin.speakers.edit', $speaker)"
                                        wire:navigate
                                    >
                                        {{ __('Edit') }}
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        wire:click="delete({{ $speaker->id }})"
                                        wire:confirm="{{ __('Delete this speaker and their event assignments?') }}"
                                        aria-label="{{ __('Delete speaker') }}"
                                    />

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="p-12 text-center">

                                <flux:text>
                                    {{ __('No speakers found.') }}
                                </flux:text>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>