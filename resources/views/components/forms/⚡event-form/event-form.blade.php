<form wire:submit="save" class="max-w-3xl space-y-6">

    {{-- Event details --}}

    <div class="ple-form-section space-y-6">

        <flux:heading size="lg">
            Event details
        </flux:heading>

        <flux:input
            label="Event title"
            wire:model="title"
            placeholder="Beyond Tomorrow"
        />

        <flux:input
            label="Slug"
            wire:model="slug"
            placeholder="Automatically generated if left empty"
        />

        <flux:select
            label="Event category"
            wire:model="eventCategoryId"
        >
            <flux:select.option value="">
                Select a category
            </flux:select.option>

            @foreach ($this->categories as $category)

                <flux:select.option value="{{ $category->id }}">
                    {{ $category->name }}
                </flux:select.option>

            @endforeach

        </flux:select>

        <flux:textarea
            label="Description"
            wire:model="description"
            rows="6"
        />

    </div>

    {{-- Date and location --}}

    <div class="ple-form-section space-y-6">

        <flux:heading size="lg">
            Date and location
        </flux:heading>

        <div class="grid gap-4 md:grid-cols-2">

            <flux:input
                type="datetime-local"
                label="Starts at (UTC)"
                wire:model="starts_at"
            />

            <flux:input
                type="datetime-local"
                label="Ends at (UTC)"
                wire:model="ends_at"
            />

            <flux:input
                label="Venue"
                wire:model="venue"
            />

            <flux:input
                label="Location"
                wire:model="location"
            />

        </div>

    </div>

    {{-- Media & links --}}

    <div class="ple-form-section space-y-6">

        <flux:heading size="lg">
            Media &amp; links
        </flux:heading>

        {{-- Cover preview --}}

        <div class="overflow-hidden rounded-xl border border-zinc-200
                    dark:border-zinc-700">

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
                in_array(parse_url($image_url, PHP_URL_SCHEME), ['http', 'https'])
            )

                <img
                    src="{{ $image_url }}"
                    alt="Event image preview"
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

            <flux:label>Upload event cover</flux:label>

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
            label="External image URL"
            wire:model.blur="image_url"
            type="url"
            placeholder="https://example.com/event.jpg"
            description="Used when no event cover has been uploaded."
        />

        <flux:input
            label="External website"
            wire:model="link"
            type="url"
            placeholder="https://example.com"
        />

    </div>

    {{-- Capacity & admission --}}

    <div class="ple-form-section space-y-6">

        <flux:heading size="lg">
            Capacity &amp; admission
        </flux:heading>

        <flux:input
            label="Maximum event capacity"
            wire:model="capacity"
            type="number"
            min="1"
            description="Maximum number of attendees across all ticket types. Leave blank for unlimited capacity."
        />

    </div>

    {{-- Publishing --}}

    <div class="ple-form-section space-y-4">

        <div class="flex items-center justify-between">

            <flux:heading size="lg">
                Publishing
            </flux:heading>

            @if ($status === 'published')
                <flux:badge color="green">
                    Published
                </flux:badge>
            @else
                <flux:badge color="zinc">
                    Draft
                </flux:badge>
            @endif

        </div>

        <div class="grid gap-4 sm:grid-cols-2">

            {{-- Draft --}}

            <label
                wire:key="publishing-draft"
                @class([
                    'relative flex cursor-pointer items-start gap-3',
                    'rounded-xl border p-4 transition-all duration-200',
                    'border-zinc-900 bg-zinc-100 dark:border-zinc-400 dark:bg-zinc-800'
                        => $status === 'draft',
                    'border-zinc-200 bg-white hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900'
                        => $status !== 'draft',
                ])
            >

                <input
                    type="radio"
                    wire:model.live="status"
                    value="draft"
                    class="mt-1 accent-zinc-900"
                />

                <div class="flex-1 space-y-1">

                    <div class="flex items-center gap-2">

                        <flux:icon.document-text
                            class="size-5 text-zinc-500"
                        />

                        <flux:heading>
                            Draft
                        </flux:heading>

                    </div>

                    <flux:text size="sm">
                        Hidden from the public catalogue.
                    </flux:text>

                </div>

            </label>

            {{-- Published --}}

            <label
                wire:key="publishing-published"
                @class([
                    'relative flex cursor-pointer items-start gap-3',
                    'rounded-xl border p-4 transition-all duration-200',
                    'border-green-600 bg-green-50 dark:bg-green-950'
                        => $status === 'published',
                    'border-zinc-200 bg-white hover:border-green-500 dark:border-zinc-700 dark:bg-zinc-900'
                        => $status !== 'published',
                ])
            >

                <input
                    type="radio"
                    wire:model.live="status"
                    value="published"
                    class="mt-1 accent-green-600"
                />

                <div class="flex-1 space-y-1">

                    <div class="flex items-center gap-2">

                        <flux:icon.globe-alt
                            class="size-5 text-green-600"
                        />

                        <flux:heading>
                            Published
                        </flux:heading>

                    </div>

                    <flux:text size="sm">
                        Visible in the public catalogue and mobile app.
                    </flux:text>

                </div>

            </label>

        </div>

        <flux:error name="status" />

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
                Save event
            </span>

            <span wire:loading wire:target="save">
                Saving...
            </span>
        </flux:button>

    </div>

</form>
