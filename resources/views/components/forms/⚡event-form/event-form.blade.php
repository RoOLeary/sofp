<form wire:submit="save" class="max-w-6xl space-y-6">

    <div class="grid items-start gap-6
                xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">

        {{-- Left column --}}

        <div class="min-w-0 space-y-6">

            {{-- Event details --}}

            <div class="ple-form-section space-y-5">

                <flux:heading size="lg">
                    {{ __('Event details') }}
                </flux:heading>

                <flux:input
                    :label="__('Event title')"
                    wire:model.live.debounce.300ms="title"
                    placeholder="Beyond Tomorrow"
                />

                <flux:input
                    :label="__('Slug')"
                    wire:model="slug"
                    :placeholder="__('Automatically generated if left empty')"
                />

                <flux:select
                    :label="__('Event category')"
                    wire:model="eventCategoryId"
                >

                    <flux:select.option value="">
                        {{ __('Select a category') }}
                    </flux:select.option>

                    @foreach ($this->categories as $category)

                        <flux:select.option value="{{ $category->id }}">
                            {{ $category->name }}
                        </flux:select.option>

                    @endforeach

                </flux:select>

                <flux:textarea
                    :label="__('Description')"
                    wire:model="description"
                    rows="7"
                    :placeholder="__('Describe the event...')"
                />

            </div>

            {{-- Scheduling --}}

            <div class="ple-form-section space-y-5">

                <div class="flex items-center gap-3">

                    <div class="flex size-10 items-center
                                justify-center rounded-xl
                                bg-[#e85b3f]/10 text-[#e85b3f]">

                        <flux:icon.calendar-days class="size-5" />

                    </div>

                    <div>

                        <flux:heading size="lg">
                            {{ __('Scheduling') }}
                        </flux:heading>

                        <flux:text size="sm">
                            {{ __('Configure the event dates and times.') }}
                        </flux:text>

                    </div>

                </div>

                <div class="grid gap-4 sm:grid-cols-2">

                    <flux:input
                        type="datetime-local"
                        :label="__('Starts at (UTC)')"
                        wire:model="starts_at"
                    />

                    <flux:input
                        type="datetime-local"
                        :label="__('Ends at (UTC)')"
                        wire:model="ends_at"
                    />

                </div>

            </div>

            {{-- Venue assignment --}}

            <div class="ple-form-section space-y-5">

                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <div class="flex size-10 items-center
                                    justify-center rounded-xl
                                    bg-[#e85b3f]/10 text-[#e85b3f]">

                            <flux:icon.map-pin class="size-5" />

                        </div>

                        <div>

                            <flux:heading size="lg">
                                {{ __('Venue') }}
                            </flux:heading>

                            <flux:text size="sm">
                                {{ __('Assign an existing venue.') }}
                            </flux:text>

                        </div>

                    </div>

                    <flux:button
                        size="sm"
                        icon="arrow-up-right"
                        :href="route('admin.venues.index')"
                        wire:navigate
                    >
                        {{ __('Venues') }}
                    </flux:button>

                </div>

                <flux:input
                    icon="magnifying-glass"
                    wire:model.live.debounce.300ms="venueSearch"
                    :placeholder="__('Search venues...')"
                />

                <flux:select
                    :label="__('Assigned venue')"
                    wire:model.live="venueId"
                >

                    <flux:select.option value="">
                        {{ __('No venue assigned') }}
                    </flux:select.option>

                    @foreach ($this->venues as $venue)

                        <flux:select.option value="{{ $venue->id }}">
                            {{ $venue->name }}
                        </flux:select.option>

                    @endforeach

                </flux:select>

                @if ($this->selectedVenue)

                    <div class="space-y-3 rounded-xl border
                                border-green-200 bg-green-50 p-4
                                dark:border-green-800 dark:bg-green-950">

                        <div class="flex items-start gap-3">

                            <flux:icon.map-pin
                                class="mt-1 size-5 shrink-0 text-green-600"
                            />

                            <div class="min-w-0 flex-1">

                                <flux:heading>
                                    {{ $this->selectedVenue->name }}
                                </flux:heading>

                                @if ($this->selectedVenue->address)

                                    <flux:text size="sm">
                                        {{ $this->selectedVenue->address }}
                                    </flux:text>

                                @endif

                            </div>

                            <flux:badge color="green">
                                Selected
                            </flux:badge>

                        </div>

                    </div>

                @elseif (
                    $venueId === '' &&
                    $event &&
                    $event->venue_id === null &&
                    $event->venue
                )

                    <div class="rounded-lg bg-amber-50 p-4
                                dark:bg-amber-950">

                        <flux:text size="sm">

                            Existing venue text: {{ $event->venue }}.
                            Select a Venue to establish a relationship.

                        </flux:text>

                    </div>

                @endif

                <flux:input
                    :label="__('Location / city')"
                    wire:model="location"
                    placeholder="Amsterdam"
                    :description="__('Retained for compatibility with existing event content.')"
                />

            </div>

            {{-- Capacity and admission --}}

            <div class="ple-form-section space-y-5">

                <div class="flex items-center gap-3">

                    <div class="flex size-10 items-center
                                justify-center rounded-xl
                                bg-[#e85b3f]/10 text-[#e85b3f]">

                        <flux:icon.ticket class="size-5" />

                    </div>

                    <div>

                        <flux:heading size="lg">
                            {{ __('Capacity and admission') }}
                        </flux:heading>

                        <flux:text size="sm">
                            {{ __('Configure overall event capacity.') }}
                        </flux:text>

                    </div>

                </div>

                <flux:input
                    :label="__('Maximum event capacity')"
                    wire:model="capacity"
                    type="number"
                    min="1"
                    :description="__('Maximum attendees across all ticket types. Leave blank for no event-wide limit.')"
                />

                <flux:text size="sm">
                    {{ __('Individual ticket types are managed separately from the Event overview and editing screens.') }}
                </flux:text>

            </div>

        </div>

        {{-- Right column --}}

        <div class="min-w-0 space-y-6">

            {{-- Event cover --}}

            <div class="ple-form-section space-y-5">

                <flux:heading size="lg">
                    {{ __('Event cover') }}
                </flux:heading>

                {{-- Event card preview --}}

                <div class="overflow-hidden rounded-xl border
                            border-zinc-200 dark:border-zinc-700">

                    @if ($cover && !$errors->has('cover'))

                        <img
                            src="{{ $cover->temporaryUrl() }}"
                            alt="New event cover preview"
                            class="aspect-video w-full object-cover"
                        />

                    @elseif ($event?->image_path)

                        <img
                            src="{{ $event->image_url }}"
                            alt="{{ $title ?: 'Event cover' }}"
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
                            alt="Event image preview"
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

                    <div class="space-y-2 p-4">

                        @if ($status === 'published')

                            <flux:badge color="green" size="sm">
                                Published
                            </flux:badge>

                        @else

                            <flux:badge size="sm">
                                Draft
                            </flux:badge>

                        @endif

                        <div class="break-words text-xl font-bold">

                            {{ filled($title)
                                ? $title
                                : 'Untitled event' }}

                        </div>

                        <div class="flex items-center gap-2
                                    text-sm text-zinc-500">

                            <flux:icon.map-pin class="size-4" />

                            {{ $this->selectedVenue?->name
                                ?? 'No venue selected' }}

                        </div>

                    </div>

                </div>

                {{-- Upload controls --}}

                <flux:field>

                    <flux:label>
                        Upload event cover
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
                    :label="__('External image URL')"
                    wire:model.blur="image_url"
                    type="url"
                    placeholder="https://example.com/event.jpg"
                    :description="__('Used when no event cover has been uploaded.')"
                />

            </div>

            {{-- External information --}}

            <div class="ple-form-section space-y-5">

                <flux:heading size="lg">
                    {{ __('External information') }}
                </flux:heading>

                <flux:input
                    :label="__('Event website')"
                    wire:model="link"
                    type="url"
                    placeholder="https://example.com"
                />

            </div>

            {{-- Publishing --}}

            <div class="ple-form-section space-y-4">

                <flux:heading size="lg">
                    {{ __('Publication') }}
                </flux:heading>

                <flux:text size="sm">
                    {{ __('Manage visibility in the public catalogue.') }}
                </flux:text>

                @foreach ([
                    'draft' => [
                        'label' => 'Draft',
                        'description' => 'Hidden from the production public catalogue.',
                    ],
                    'published' => [
                        'label' => 'Published',
                        'description' => 'Available in the public catalogue and mobile app.',
                    ],
                ] as $value => $option)

                    <label
                        wire:key="event-publication-{{ $value }}"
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

                <flux:error name="status" />

            </div>

        </div>

    </div>

    {{-- Form actions --}}

    <div class="flex items-center justify-end gap-3
                border-t border-zinc-200 pt-6
                dark:border-zinc-700">

        <flux:button
            variant="ghost"
            :href="route('admin.events.index')"
            wire:navigate
        >
            {{ __('Cancel') }}
        </flux:button>

        <flux:button
            type="submit"
            variant="primary"
            icon="check"
            wire:loading.attr="disabled"
            wire:target="cover,save"
        >

            <span wire:loading.remove wire:target="save">
                Save event
            </span>

            <span wire:loading wire:target="save">
                Saving...
            </span>

        </flux:button>

    </div>

</form>