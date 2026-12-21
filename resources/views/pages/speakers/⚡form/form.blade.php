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

                <div class="flex flex-col gap-6 sm:flex-row sm:items-start">

                    {{-- Portrait preview --}}

                    <div class="shrink-0">

                        @if ($portrait && !$errors->has('portrait'))

                            <img
                                src="{{ $portrait->temporaryUrl() }}"
                                alt="New portrait preview"
                                class="h-48 w-36 rounded-xl object-cover"
                            />

                        @elseif ($speaker?->image_path)

                            <img
                                src="{{ $speaker->image_url }}"
                                alt="{{ $name }}"
                                class="h-48 w-36 rounded-xl object-cover"
                            />

                        @elseif (
                            filter_var($imageUrl, FILTER_VALIDATE_URL) &&
                            in_array(parse_url($imageUrl, PHP_URL_SCHEME), ['http', 'https'])
                        )

                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $name }}"
                                class="h-48 w-36 rounded-xl object-cover"
                            />

                        @else

                            <div class="flex h-48 w-36 items-center
                                        justify-center rounded-xl
                                        bg-zinc-100 dark:bg-zinc-800">

                                <flux:icon.user
                                    class="size-12 text-zinc-400"
                                />

                            </div>

                        @endif

                    </div>

                    {{-- Upload controls --}}

                    <div class="min-w-0 flex-1 space-y-4">

                        <flux:field>

                            <flux:label>Upload portrait</flux:label>

                            <input
                                type="file"
                                wire:model="portrait"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-sm text-zinc-500
                                    file:mr-4 file:rounded-lg
                                    file:border-0 file:bg-zinc-100
                                    file:px-4 file:py-2.5
                                    file:font-medium file:cursor-pointer
                                    dark:file:bg-zinc-700
                                    dark:file:text-white"
                            />

                            <flux:description>
                                JPG, PNG or WebP. Maximum 5 MB.
                            </flux:description>

                            <flux:error name="portrait" />

                        </flux:field>

                        <div
                            wire:loading
                            wire:target="portrait"
                            class="text-sm text-zinc-500"
                        >
                            Uploading portrait...
                        </div>

                        @if ($portrait && !$errors->has('portrait'))

                            <flux:badge color="green" icon="check">
                                Ready to save
                            </flux:badge>

                        @endif

                        <flux:separator />

                        <flux:input
                            type="url"
                            label="External image URL"
                            wire:model.blur="imageUrl"
                            placeholder="https://..."
                            description="Used when no portrait has been uploaded."
                        />

                    </div>

                </div>

            </div>

            {{-- Speaker status and featured flag --}}

            <div class="space-y-5 rounded-xl border border-zinc-200
            p-6 dark:border-zinc-700">

                <flux:heading size="lg">
                    Publication
                </flux:heading>

                <flux:subheading>
                    Manage speaker visibility and homepage promotion.
                </flux:subheading>

                <flux:select
                    wire:model.live="status"
                    label="Publication status"
                >
                    <flux:select.option value="draft">
                        Draft
                    </flux:select.option>

                    <flux:select.option value="published">
                        Published
                    </flux:select.option>

                    <flux:select.option value="private">
                        Private
                    </flux:select.option>
                </flux:select>

                <flux:separator />

                <flux:switch
                    wire:model.live="is_featured"
                    label="Is Featured"
                    description="Display this speaker in the app homepage carousel."
                />

                @if ($is_featured && $status !== 'published')

                    <div class="rounded-lg bg-amber-50 p-3
                                dark:bg-amber-950">

                        <flux:text size="sm">
                            This speaker is marked as featured,
                            but will not appear in the app until published.
                        </flux:text>

                    </div>

                @endif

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
                                        {{ $talk->event?->title ?? 'Unassigned' }}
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
                wire:loading.attr="disabled"
                wire:target="portrait,save"
            >
                Save speaker
            </flux:button>

        </div>

    </form>

</div>
