<div class="max-w-6xl space-y-6">

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                {{ $talk ? 'Edit talk' : 'New talk' }}
            </flux:heading>

            <flux:text>
                Manage session content, speakers and scheduling.
            </flux:text>

        </div>

        <flux:button
            icon="arrow-left"
            :href="route('admin.talks.index')"
            wire:navigate
        >
            Talks
        </flux:button>

    </div>

    <form wire:submit="save" class="space-y-6">

        <div class="grid items-start gap-6
                    xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">

            {{-- Left column --}}

            <div class="min-w-0 space-y-6">

                {{-- Talk details --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        Talk details
                    </flux:heading>

                    <flux:input
                        label="Talk title"
                        wire:model.live.debounce.300ms="title"
                        placeholder="Enter talk title"
                    />

                    <flux:select
                        label="Session type"
                        wire:model.live="type"
                    >
                        <flux:select.option value="talk">
                            Talk
                        </flux:select.option>

                        <flux:select.option value="keynote">
                            Keynote
                        </flux:select.option>

                        <flux:select.option value="panel">
                            Panel discussion
                        </flux:select.option>

                        <flux:select.option value="workshop">
                            Workshop
                        </flux:select.option>

                        <flux:select.option value="fireside">
                            Fireside chat
                        </flux:select.option>

                        <flux:select.option value="other">
                            Other
                        </flux:select.option>

                    </flux:select>

                    <flux:textarea
                        label="Short description"
                        wire:model.live.debounce.400ms="excerpt"
                        rows="3"
                        placeholder="A brief introduction to the talk..."
                    />

                    <flux:textarea
                        label="Full description"
                        wire:model="description"
                        rows="7"
                        placeholder="Full session information..."
                    />

                </div>

                {{-- Event assignment --}}

                <div class="ple-form-section space-y-5">

                    <div class="flex items-center gap-3">

                        <div class="flex size-10 items-center
                                    justify-center rounded-xl
                                    bg-[#e85b3f]/10 text-[#e85b3f]">

                            <flux:icon.calendar-days class="size-5" />

                        </div>

                        <div>

                            <flux:heading size="lg">
                                Event assignment
                            </flux:heading>

                            <flux:text size="sm">
                                Connect this session to an existing event.
                            </flux:text>

                        </div>

                    </div>

                    <flux:input
                        wire:model.live.debounce.300ms="eventSearch"
                        icon="magnifying-glass"
                        placeholder="Search events..."
                    />

                    <flux:select
                        wire:model.live="event_id"
                        label="Event (optional)"
                    >

                        <flux:select.option value="">
                            No event — unassigned draft
                        </flux:select.option>

                        @foreach ($this->events as $event)

                            <flux:select.option value="{{ $event->id }}">

                                {{ $event->title }}
                                · {{ $event->starts_at?->format('d M Y, H:i') }}
                                · {{ $event->venueRecord?->name
                                    ?? $event->venue
                                    ?? 'No venue' }}

                            </flux:select.option>

                        @endforeach

                    </flux:select>

                    @if ($this->selectedEvent)

                        <div class="rounded-xl border border-green-200
                                    bg-green-50 p-4
                                    dark:border-green-800 dark:bg-green-950">

                            <div class="flex items-center gap-3">

                                <flux:icon.calendar-days
                                    class="size-5 shrink-0 text-green-600"
                                />

                                <div class="min-w-0 flex-1">

                                    <flux:heading>
                                        {{ $this->selectedEvent->title }}
                                    </flux:heading>

                                    <flux:text size="sm">

                                        {{ $this->selectedEvent->starts_at
                                            ?->format('d M Y, H:i') }}

                                        · {{ $this->selectedEvent->venueRecord?->name
                                            ?? $this->selectedEvent->venue
                                            ?? 'No venue' }}

                                    </flux:text>

                                </div>

                                <flux:badge color="green">
                                    Selected
                                </flux:badge>

                            </div>

                        </div>

                    @else

                        <div class="rounded-lg bg-amber-50 p-4
                                    dark:bg-amber-950">

                            <flux:text size="sm">
                                This Talk can be saved as an independent
                                draft and assigned to an Event later.
                                Publishing requires an Event.
                            </flux:text>

                        </div>

                    @endif

                </div>

                {{-- Speakers --}}

                <div class="ple-form-section space-y-5">

                    <div class="flex flex-wrap items-center
                                justify-between gap-3">

                        <div>

                            <flux:heading size="lg">
                                Speakers
                            </flux:heading>

                            <flux:text size="sm">
                                Assign one or more speakers to this session.
                            </flux:text>

                        </div>

                        <flux:badge>
                            {{ count($speakerIds) }} assigned
                        </flux:badge>

                    </div>

                    <flux:input
                        wire:model.live.debounce.300ms="speakerSearch"
                        icon="magnifying-glass"
                        placeholder="Search speakers by name or role..."
                    />

                    <div class="max-h-96 space-y-3 overflow-y-auto">

                        @forelse ($this->speakers as $speaker)

                            <label
                                wire:key="speaker-assignment-{{ $speaker->id }}"
                                @class([
                                    'flex cursor-pointer items-center gap-3',
                                    'rounded-xl border p-4 transition-colors',

                                    'border-green-500 bg-green-50
                                     dark:bg-green-950'
                                        => in_array(
                                            (string) $speaker->id,
                                            $speakerIds,
                                            true
                                        ),

                                    'border-zinc-200
                                     hover:border-zinc-400
                                     dark:border-zinc-700'
                                        => !in_array(
                                            (string) $speaker->id,
                                            $speakerIds,
                                            true
                                        ),
                                ])
                            >

                                <input
                                    type="checkbox"
                                    wire:model.live="speakerIds"
                                    value="{{ $speaker->id }}"
                                    class="size-4 accent-green-600"
                                />

                                @if ($speaker->image_url)

                                    <img
                                        src="{{ $speaker->image_url }}"
                                        alt=""
                                        class="size-11 rounded-lg object-cover"
                                    />

                                @else

                                    <flux:avatar :name="$speaker->name" />

                                @endif

                                <div class="min-w-0 flex-1">

                                    <div class="font-semibold">
                                        {{ $speaker->name }}
                                    </div>

                                    <flux:text size="sm">
                                        {{ $speaker->role }}
                                    </flux:text>

                                </div>

                                @if ($speaker->status !== 'published')

                                    <flux:badge size="sm" color="zinc">
                                        {{ ucfirst($speaker->status) }}
                                    </flux:badge>

                                @endif

                            </label>

                        @empty

                            <div class="rounded-lg border border-dashed
                                        border-zinc-300 p-6 text-center
                                        dark:border-zinc-700">

                                <flux:text>
                                    No matching speakers found.
                                </flux:text>

                            </div>

                        @endforelse

                    </div>

                    <flux:error name="speakerIds" />
                    <flux:error name="speakerIds.*" />

                </div>

                {{-- Venue and scheduling --}}

                <div class="ple-form-section space-y-5">

                    <div class="flex items-center gap-3">

                        <div class="flex size-10 items-center
                                    justify-center rounded-xl
                                    bg-[#e85b3f]/10 text-[#e85b3f]">

                            <flux:icon.map-pin class="size-5" />

                        </div>

                        <div>

                            <flux:heading size="lg">
                                Venue and scheduling
                            </flux:heading>

                            <flux:text size="sm">
                                Manage the session location and timing.
                            </flux:text>

                        </div>

                    </div>

                    <flux:input
                        wire:model.live.debounce.300ms="venueSearch"
                        icon="magnifying-glass"
                        placeholder="Search venues..."
                    />

                    <flux:select
                        wire:model.live="venue_id"
                        label="Venue"
                    >

                        <flux:select.option value="">
                            Inherit event venue
                        </flux:select.option>

                        @foreach ($this->venues as $venue)

                            <flux:select.option value="{{ $venue->id }}">
                                {{ $venue->name }}
                            </flux:select.option>

                        @endforeach

                    </flux:select>

                    <div class="flex items-start gap-3 rounded-xl
                                bg-zinc-50 p-4 dark:bg-zinc-800">

                        <flux:icon.map-pin
                            class="mt-1 size-5 shrink-0 text-[#e85b3f]"
                        />

                        <div class="min-w-0 flex-1">

                            <flux:heading>

                                {{ $this->effectiveVenue?->name
                                    ?? 'No venue assigned' }}

                            </flux:heading>

                            @if ($this->effectiveVenue?->address)

                                <flux:text size="sm">
                                    {{ $this->effectiveVenue->address }}
                                </flux:text>

                            @endif

                            <flux:text size="sm">

                                @if ($venue_id !== '')

                                    This session has an explicit Venue.

                                @elseif ($this->eventVenue)

                                    This session inherits the Event's Venue.

                                @else

                                    Select a Venue or inherit one when
                                    an Event with a Venue is assigned.

                                @endif

                            </flux:text>

                        </div>

                        @if ($venue_id !== '')

                            <flux:badge color="amber">
                                Override
                            </flux:badge>

                        @elseif ($this->eventVenue)

                            <flux:badge color="green">
                                Inherited
                            </flux:badge>

                        @endif

                    </div>

                    <flux:input
                        wire:model="stage"
                        label="Stage / Room"
                        placeholder="Main stage"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">

                        <flux:input
                            wire:model="starts_at"
                            label="Starts at (UTC)"
                            type="datetime-local"
                        />

                        <flux:input
                            wire:model="ends_at"
                            label="Ends at (UTC)"
                            type="datetime-local"
                        />

                    </div>

                </div>

            </div>

            {{-- Right column --}}

            <div class="min-w-0 space-y-6">

                {{-- Live preview and cover --}}

                <div class="ple-form-section space-y-5">

                    <div class="flex items-center justify-between">

                        <flux:heading size="lg">
                            Talk preview
                        </flux:heading>

                        <flux:badge>
                            Live preview
                        </flux:badge>

                    </div>

                    <div class="overflow-hidden rounded-xl border
                                border-zinc-200 dark:border-zinc-700">

                        @if ($cover && !$errors->has('cover'))

                            <img
                                src="{{ $cover->temporaryUrl() }}"
                                alt="New talk cover preview"
                                class="aspect-video w-full object-cover"
                            />

                        @elseif ($talk?->image_path)

                            <img
                                src="{{ $talk->image_url }}"
                                alt="{{ $title ?: 'Talk cover' }}"
                                class="aspect-video w-full object-cover"
                            />

                        @elseif (
                            filter_var($image_url, FILTER_VALIDATE_URL) &&
                            in_array(
                                parse_url($image_url, PHP_URL_SCHEME),
                                ['http', 'https']
                            )
                        )

                            <img
                                src="{{ $image_url }}"
                                alt="Talk cover preview"
                                class="aspect-video w-full object-cover"
                            />

                        @else

                            <div class="flex aspect-video w-full
                                        items-center justify-center
                                        bg-zinc-100 dark:bg-zinc-800">

                                <flux:icon.photo
                                    class="size-12 text-zinc-400"
                                />

                            </div>

                        @endif

                        <div class="space-y-4 p-5">

                            <div class="flex flex-wrap gap-2">

                                <flux:badge>
                                    {{ str($type)->headline() }}
                                </flux:badge>

                                <flux:badge
                                    :color="match ($status) {
                                        'published' => 'green',
                                        'cancelled' => 'red',
                                        default => 'zinc',
                                    }"
                                >
                                    {{ ucfirst($status) }}
                                </flux:badge>

                            </div>

                            <div class="break-words text-2xl
                                        font-bold tracking-tight">

                                {{ filled($title)
                                    ? $title
                                    : 'Untitled talk' }}

                            </div>

                            @if ($excerpt)

                                <flux:text>
                                    {{ Str::limit($excerpt, 180) }}
                                </flux:text>

                            @endif

                            <div class="flex items-center gap-2
                                        text-sm text-zinc-500">

                                <flux:icon.calendar-days class="size-4" />

                                {{ $this->selectedEvent?->title
                                    ?? 'No event assigned' }}

                            </div>

                            <div class="flex items-center gap-2
                                        text-sm text-zinc-500">

                                <flux:icon.map-pin class="size-4" />

                                {{ $this->effectiveVenue?->name
                                    ?? 'No venue assigned' }}

                            </div>

                            @if ($this->selectedSpeakers->isNotEmpty())

                                <flux:separator />

                                <div class="space-y-3">

                                    @foreach ($this->selectedSpeakers as $speaker)

                                        <div
                                            wire:key="preview-speaker-{{ $speaker->id }}"
                                            class="flex items-center gap-3"
                                        >

                                            @if ($speaker->image_url)

                                                <img
                                                    src="{{ $speaker->image_url }}"
                                                    alt=""
                                                    class="size-9 rounded-full object-cover"
                                                />

                                            @else

                                                <flux:avatar
                                                    :name="$speaker->name"
                                                    size="sm"
                                                />

                                            @endif

                                            <div>

                                                <div class="text-sm font-semibold">
                                                    {{ $speaker->name }}
                                                </div>

                                                <flux:text size="sm">
                                                    {{ $speaker->role }}
                                                </flux:text>

                                            </div>

                                        </div>

                                    @endforeach

                                </div>

                            @endif

                        </div>

                    </div>

                    {{-- Upload controls --}}

                    <flux:field>

                        <flux:label>
                            Upload talk cover
                        </flux:label>

                        <input
                            type="file"
                            wire:model="cover"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-zinc-500
                                   file:mr-4 file:cursor-pointer
                                   file:rounded-lg file:border-0
                                   file:bg-zinc-100 file:px-4
                                   file:py-2.5 file:font-medium
                                   dark:file:bg-zinc-700
                                   dark:file:text-white"
                        />

                        <flux:description>
                            JPG, PNG or WebP. Maximum 5 MB.
                            Landscape images (16:9) recommended.
                        </flux:description>

                        <flux:error name="cover" />

                    </flux:field>

                    <div
                        wire:loading
                        wire:target="cover"
                        class="text-sm text-zinc-500"
                    >
                        Uploading cover...
                    </div>

                    @if ($cover && !$errors->has('cover'))

                        <flux:badge color="green" icon="check">
                            Ready to save
                        </flux:badge>

                    @endif

                    <flux:separator />

                    <flux:input
                        wire:model.blur="image_url"
                        label="External cover image URL"
                        type="url"
                        placeholder="https://..."
                        description="Used when no talk cover has been uploaded."
                    />

                </div>

                {{-- Recording --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        Recording
                    </flux:heading>

                    <flux:input
                        wire:model="recording_url"
                        label="Recording URL"
                        type="url"
                        placeholder="https://..."
                    />

                </div>

                {{-- Publication --}}

                <div class="ple-form-section space-y-4">

                    <flux:heading size="lg">
                        Publication
                    </flux:heading>

                    @foreach ([
                        'draft' => [
                            'label' => 'Draft',
                            'description' =>
                                'Not visible in the public programme.',
                        ],
                        'published' => [
                            'label' => 'Published',
                            'description' =>
                                'Publicly visible when the parent Event is published.',
                        ],
                        'cancelled' => [
                            'label' => 'Cancelled',
                            'description' =>
                                'Excluded from the public programme and assignment selector.',
                        ],
                    ] as $value => $option)

                        <label
                            wire:key="talk-publication-{{ $value }}"
                            @class([
                                'flex cursor-pointer items-start gap-3',
                                'rounded-xl border p-4 transition-colors',

                                'border-[#e85b3f] bg-[#e85b3f]/5'
                                    => $status === $value,

                                'border-zinc-200 hover:border-zinc-400
                                 dark:border-zinc-700'
                                    => $status !== $value,
                            ])
                        >

                            <input
                                type="radio"
                                wire:model.live="status"
                                value="{{ $value }}"
                                class="mt-1 accent-[#e85b3f]"
                            />

                            <div class="flex-1 space-y-1">

                                <flux:heading>
                                    {{ $option['label'] }}
                                </flux:heading>

                                <flux:text size="sm">
                                    {{ $option['description'] }}
                                </flux:text>

                            </div>

                        </label>

                    @endforeach

                    @if ($status === 'published' && $event_id === '')

                        <div class="rounded-lg bg-amber-50 p-3
                                    dark:bg-amber-950">

                            <flux:text size="sm">
                                Assign this Talk to an Event
                                before publishing.
                            </flux:text>

                        </div>

                    @endif

                    <flux:error name="status" />

                </div>

            </div>

        </div>

        {{-- Actions --}}

        <div class="flex justify-end gap-3 border-t
                    border-zinc-200 pt-6 dark:border-zinc-700">

            <flux:button
                variant="ghost"
                :href="route('admin.talks.index')"
                wire:navigate
            >
                Cancel
            </flux:button>

            <flux:button
                type="submit"
                variant="primary"
                icon="check"
                wire:loading.attr="disabled"
                wire:target="cover,save"
            >

                <span wire:loading.remove wire:target="save">
                    Save talk
                </span>

                <span wire:loading wire:target="save">
                    Saving...
                </span>

            </flux:button>

        </div>

    </form>

</div>