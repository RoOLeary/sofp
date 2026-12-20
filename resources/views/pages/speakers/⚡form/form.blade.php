<div class="max-w-4xl space-y-6">

    {{-- Header --}}

    <div class="flex items-center justify-between">

        <div>

            <flux:heading size="xl">
                {{ $speaker?->exists ? 'Edit speaker' : 'New speaker' }}
            </flux:heading>

            <flux:text>
                Manage speaker information, social links and appearances.
            </flux:text>

        </div>

        <flux:button
            icon="arrow-left"
            :href="route('admin.speakers.index')"
            wire:navigate
        >
            Speakers
        </flux:button>

    </div>

    {{-- Tabs --}}

    <div class="flex gap-6 overflow-x-auto border-b border-zinc-200
                dark:border-zinc-700">

        @foreach ([
            'profile' => 'Profile',
            'social' => 'Social links',
            'appearances' => 'Talks & Appearances',
        ] as $tab => $label)

            <button
                type="button"
                wire:click="$set('activeTab', '{{ $tab }}')"
                @class([
                    'cursor-pointer whitespace-nowrap border-b-2 pb-3
                     text-sm font-medium transition-colors',

                    'border-[#e85b3f] text-zinc-900 dark:text-white'
                        => $activeTab === $tab,

                    'border-transparent text-zinc-500 hover:text-zinc-900
                     dark:hover:text-white'
                        => $activeTab !== $tab,
                ])
            >
                {{ $label }}
            </button>

        @endforeach

    </div>

    <form wire:submit="save" class="space-y-6">

        {{-- Profile --}}

        @if ($activeTab === 'profile')

            <div class="ple-form-section space-y-6">

                <flux:heading size="lg">
                    Speaker details
                </flux:heading>

                <flux:input
                    label="Full name"
                    wire:model="name"
                    placeholder="Speaker name"
                />

                <flux:input
                    label="Role / organisation"
                    wire:model="role"
                    placeholder="Product Designer at Studio..."
                />

                <flux:select
                    label="Speaker category"
                    wire:model="categoryId"
                >

                    <flux:select.option value="">
                        No category
                    </flux:select.option>

                    @foreach ($this->categories as $category)

                        <flux:select.option value="{{ $category->id }}">
                            {{ $category->name }}
                        </flux:select.option>

                    @endforeach

                </flux:select>

                <flux:textarea
                    label="Biography"
                    wire:model="bio"
                    rows="8"
                />

            </div>

            {{-- Portrait --}}

            <div class="ple-form-section space-y-4">

                <flux:heading size="lg">
                    Speaker portrait
                </flux:heading>

                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">

                    @if (filter_var($imageUrl, FILTER_VALIDATE_URL) &&
                         in_array(parse_url($imageUrl, PHP_URL_SCHEME), ['http', 'https']))

                        <img
                            src="{{ $imageUrl }}"
                            alt="{{ $name ?: 'Speaker portrait' }}"
                            class="h-40 w-32 rounded-xl object-cover"
                        />

                    @else

                        <div class="flex h-40 w-32 items-center
                                    justify-center rounded-xl
                                    bg-zinc-100 dark:bg-zinc-800">

                            <flux:icon.user
                                class="size-10 text-zinc-400"
                            />

                        </div>

                    @endif

                    <div class="flex-1">

                        <flux:input
                            type="url"
                            label="Image URL"
                            wire:model.blur="imageUrl"
                            placeholder="https://..."
                        />

                    </div>

                </div>

            </div>

        @endif

        {{-- Social links --}}

        @if ($activeTab === 'social')

            <div class="ple-form-section space-y-5">

                <flux:heading size="lg">
                    Social links
                </flux:heading>

                <flux:text>
                    Links will be available on the speaker profile
                    and associated talk screens.
                </flux:text>

                @foreach ([
                    'website' => 'Website',
                    'linkedin' => 'LinkedIn',
                    'instagram' => 'Instagram',
                    'bluesky' => 'Bluesky',
                    'x' => 'X / Twitter',
                    'github' => 'GitHub',
                    'youtube' => 'YouTube',
                ] as $platform => $label)

                    <flux:input
                        type="url"
                        :label="$label"
                        wire:model="socialLinks.{{ $platform }}"
                        placeholder="https://..."
                    />

                @endforeach

            </div>

        @endif

        {{-- Talks & Appearances --}}

        @if ($activeTab === 'appearances')

            <div class="ple-form-section space-y-4">

                <div class="flex items-center justify-between gap-3">

                    <div>

                        <flux:heading size="lg">
                            Talks & Sessions
                        </flux:heading>

                        <flux:text>
                            Assign talks to this speaker.
                        </flux:text>

                    </div>

                    @if ($speaker?->exists)

                        <flux:button
                            size="sm"
                            icon="plus"
                            :href="route('admin.talks.create', [
                                'speaker' => $speaker->id
                            ])"
                            wire:navigate
                        >
                            New talk
                        </flux:button>

                    @endif

                </div>

                <flux:badge>
                    {{ count($talkIds) }} assigned
                </flux:badge>

                <div class="max-h-96 space-y-3 overflow-y-auto">

                    @forelse ($this->talks as $talk)

                        <div
                            wire:key="talk-assignment-{{ $talk->id }}"
                            @class([
                                'flex items-center gap-3 rounded-xl border p-4',

                                'border-green-500 bg-green-50 dark:bg-green-950'
                                    => in_array((string) $talk->id, $talkIds, true),

                                'border-zinc-200 dark:border-zinc-700'
                                    => !in_array((string) $talk->id, $talkIds, true),
                            ])
                        >

                            <label class="flex flex-1 cursor-pointer
                                          items-center gap-3">

                                <input
                                    type="checkbox"
                                    wire:model.live="talkIds"
                                    value="{{ $talk->id }}"
                                    class="size-4 accent-green-600"
                                />

                                <div class="flex-1">

                                    <div class="font-semibold">
                                        {{ $talk->title }}
                                    </div>

                                    <flux:text size="sm">
                                        {{ $talk->event->title }}
                                    </flux:text>

                                    @if ($talk->starts_at)

                                        <flux:text size="sm">
                                            {{ $talk->starts_at->format('d M Y, H:i') }}
                                        </flux:text>

                                    @endif

                                </div>

                            </label>

                            <flux:badge size="sm">
                                {{ str($talk->type)->headline() }}
                            </flux:badge>

                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="pencil-square"
                                :href="route('admin.talks.edit', $talk)"
                                wire:navigate
                            />

                        </div>

                    @empty

                        <div class="rounded-xl border border-dashed
                                    border-zinc-300 p-6 text-center">

                            <flux:text>
                                No talks or sessions available.
                            </flux:text>

                        </div>

                    @endforelse

                </div>

                <flux:error name="talkIds" />
                <flux:error name="talkIds.*" />

                <flux:text size="sm">
                    Save speaker to confirm assignments before
                    navigating away.
                </flux:text>

            </div>

            {{-- Direct event assignments --}}

            <div class="ple-form-section space-y-4">

                <div class="flex items-center justify-between">

                    <flux:heading size="lg">
                        Direct event assignments
                    </flux:heading>

                    <flux:badge>
                        {{ count($eventIds) }} assigned
                    </flux:badge>

                </div>

                <flux:text>
                    Existing event associations, independent of talk assignments.
                </flux:text>

                @forelse ($this->events as $event)

                    <label
                        wire:key="event-assignment-{{ $event->id }}"
                        class="flex cursor-pointer items-center gap-3
                               rounded-xl border border-zinc-200 p-4
                               dark:border-zinc-700"
                    >

                        <input
                            type="checkbox"
                            wire:model.live="eventIds"
                            value="{{ $event->id }}"
                            class="size-4 accent-green-600"
                        />

                        <div class="flex-1">

                            <div class="font-semibold">
                                {{ $event->title }}
                            </div>

                            <flux:text size="sm">
                                {{ $event->starts_at?->format('d M Y') ?? 'TBC' }}
                            </flux:text>

                        </div>

                        <flux:badge>
                            {{ ucfirst($event->status) }}
                        </flux:badge>

                    </label>

                @empty

                    <flux:text>No events available.</flux:text>

                @endforelse

                <flux:error name="eventIds" />
                <flux:error name="eventIds.*" />

            </div>

        @endif

        {{-- Actions --}}

        <div class="flex items-center justify-end gap-3">

            <flux:button
                variant="ghost"
                :href="route('admin.speakers.index')"
                wire:navigate
            >
                Cancel
            </flux:button>

            <flux:button
                variant="primary"
                type="submit"
                icon="check"
            >
                Save speaker
            </flux:button>

        </div>

    </form>

</div>