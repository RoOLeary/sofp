<div class="space-y-6">

    {{-- Header --}}

    <div class="flex items-start justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ $talk ? 'Edit talk' : 'Create talk' }}
            </flux:heading>

            <flux:subheading>
                Manage session content, speakers and scheduling.
            </flux:subheading>
        </div>

        <flux:button
            variant="ghost"
            icon="arrow-left"
            :href="route('admin.talks.index')"
            wire:navigate
        >
            Back to talks
        </flux:button>

    </div>

    <form wire:submit="save" class="space-y-6">

        <div class="grid items-start gap-6 lg:grid-cols-3">

            {{-- Main content --}}

            <div class="space-y-6 lg:col-span-2">

                <div class="space-y-5 rounded-xl border border-zinc-200
                            p-6 dark:border-zinc-700">

                    <flux:heading size="lg">
                        Talk details
                    </flux:heading>

                    <flux:select wire:model.live="event_id" label="Event">
                        <flux:select.option value="">
                            No event — unassigned draft
                        </flux:select.option>

                        @foreach ($this->events as $event)
                            <flux:select.option :value="$event->id">
                                {{ $event->title }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>

                    @if ($event_id === '')
                        <div class="rounded-lg bg-zinc-50
                                    dark:bg-zinc-800 p-3">

                            <flux:text size="sm">
                                You can save this talk as a draft and add it
                                to an event later. Publishing requires an event.
                            </flux:text>

                        </div>
                    @endif

                    <flux:input
                        wire:model="title"
                        label="Talk title"
                        placeholder="Enter talk title"
                    />

                    <flux:textarea
                        wire:model="excerpt"
                        label="Short description"
                        rows="3"
                        placeholder="A brief introduction to the talk..."
                    />

                    <flux:textarea
                        wire:model="description"
                        label="Full description"
                        rows="8"
                        placeholder="Full session information..."
                    />

                </div>

                {{-- Speakers --}}

                <div class="space-y-4 rounded-xl border border-zinc-200
                            p-6 dark:border-zinc-700">

                    <flux:heading size="lg">
                        Speakers
                    </flux:heading>

                    <flux:subheading>
                        Assign one or more speakers to this session.
                    </flux:subheading>

                    <div class="max-h-80 overflow-y-auto">

                        <flux:checkbox.group wire:model="speakerIds">

                            @foreach ($this->speakers as $speaker)

                                <div
                                    wire:key="speaker-{{ $speaker->id }}"
                                    class="flex items-center gap-3 py-3"
                                >

                                    <flux:checkbox :value="(string) $speaker->id" />

                                    @if ($speaker->image_url)
                                        <img
                                            src="{{ $speaker->image_url }}"
                                            alt=""
                                            class="size-10 rounded-full object-cover"
                                        />
                                    @else
                                        <flux:avatar :name="$speaker->name" />
                                    @endif

                                    <div>
                                        <div class="text-sm font-medium">
                                            {{ $speaker->name }}
                                        </div>

                                        <div class="text-xs text-zinc-500">
                                            {{ $speaker->role }}
                                        </div>
                                    </div>

                                </div>

                            @endforeach

                        </flux:checkbox.group>

                    </div>

                    <flux:error name="speakerIds" />
                    <flux:error name="speakerIds.*" />

                </div>

                {{-- Media --}}

                <div class="space-y-4 rounded-xl border border-zinc-200
                            p-6 dark:border-zinc-700">

                    <flux:heading size="lg">
                        Media &amp; Resources
                    </flux:heading>

                    <div class="overflow-hidden rounded-xl border border-zinc-200
                                dark:border-zinc-700">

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
                            in_array(parse_url($image_url, PHP_URL_SCHEME), ['http', 'https'])
                        )

                            <img
                                src="{{ $image_url }}"
                                alt="Talk cover preview"
                                class="aspect-video w-full object-cover"
                            />

                        @else

                            <div class="flex aspect-video w-full items-center justify-center
                                        bg-zinc-100 dark:bg-zinc-800">
                                <flux:icon.photo class="size-12 text-zinc-400" />
                            </div>

                        @endif

                    </div>

                    <flux:field>

                        <flux:label>Upload talk cover</flux:label>

                        <input
                            type="file"
                            wire:model="cover"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-zinc-500
                                   file:mr-4 file:cursor-pointer file:rounded-lg
                                   file:border-0 file:bg-zinc-100
                                   file:px-4 file:py-2.5 file:font-medium
                                   dark:file:bg-zinc-700 dark:file:text-white"
                        />

                        <flux:description>
                            JPG, PNG or WebP. Maximum 5 MB.
                            A landscape image (16:9) is recommended.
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

                    <flux:input
                        wire:model="recording_url"
                        label="Recording URL"
                        type="url"
                    />

                </div>

            </div>

            {{-- Right column --}}

            <div class="space-y-6">

                {{-- Publication --}}

                <div class="space-y-4 rounded-xl border border-zinc-200
                            p-6 dark:border-zinc-700">

                    <flux:heading size="lg">
                        Publication
                    </flux:heading>

                    <flux:select wire:model="status" label="Status">
                        <flux:select.option value="draft">Draft</flux:select.option>
                        <flux:select.option value="published">Published</flux:select.option>
                        <flux:select.option value="cancelled">Cancelled</flux:select.option>
                    </flux:select>

                    <flux:select wire:model="type" label="Session type">
                        <flux:select.option value="talk">Talk</flux:select.option>
                        <flux:select.option value="keynote">Keynote</flux:select.option>
                        <flux:select.option value="panel">Panel discussion</flux:select.option>
                        <flux:select.option value="workshop">Workshop</flux:select.option>
                        <flux:select.option value="fireside">Fireside chat</flux:select.option>
                        <flux:select.option value="other">Other</flux:select.option>
                    </flux:select>

                </div>

                {{-- Schedule --}}

                <div class="space-y-4 rounded-xl border border-zinc-200
                            p-6 dark:border-zinc-700">

                    <flux:heading size="lg">
                        Scheduling
                    </flux:heading>

                    <div class="space-y-4">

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

                        @if ($venue_id === '')

                            <div class="flex items-start gap-3 rounded-lg
                                        bg-zinc-50 dark:bg-zinc-800 p-3">

                                <flux:icon.map-pin class="size-5 shrink-0" />

                                <div>

                                    <div class="text-sm font-medium">
                                        {{ $this->eventVenue?->name ?? 'No inherited venue' }}
                                    </div>

                                    <flux:text size="sm">
                                        @if ($this->eventVenue)
                                            This talk inherits its venue from the parent event.
                                        @else
                                            @if ($event_id === '')
                                                Select a venue now or inherit one when an event is assigned.
                                            @else
                                                Select a venue or configure one on the parent event.
                                            @endif
                                        @endif
                                    </flux:text>

                                </div>

                            </div>

                        @endif

                        <flux:input
                            wire:model="stage"
                            label="Stage / Room"
                            placeholder="Main stage"
                        />

                    </div>

                    <flux:input
                        wire:model="starts_at"
                        label="Starts at"
                        type="datetime-local"
                    />

                    <flux:input
                        wire:model="ends_at"
                        label="Ends at"
                        type="datetime-local"
                    />

                </div>

            </div>

        </div>

        {{-- Actions --}}

        <div class="flex justify-end gap-3">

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
