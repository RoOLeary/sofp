<div class="max-w-3xl space-y-6">

    <div class="flex items-center justify-between">

        <div>

            <flux:heading size="xl">
                {{ $speaker?->exists ? 'Edit speaker' : 'New speaker' }}
            </flux:heading>

            <flux:text>
                Speaker profile and event assignments.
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

    <form wire:submit="save" class="space-y-6">

        {{-- Speaker information --}}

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

        {{-- Speaker portrait --}}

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

        {{-- Event relationships --}}

        <div class="ple-form-section space-y-4">

            <div class="flex items-center justify-between">

                <flux:heading size="lg">
                    Event assignments
                </flux:heading>

                <flux:badge>
                    {{ count($eventIds) }} assigned
                </flux:badge>

            </div>

            <div class="space-y-3">

                @forelse ($this->events as $event)

                    <div
                        wire:key="event-assignment-{{ $event->id }}"
                        @class([
                            'rounded-xl border p-4 transition-colors',
                            'border-green-500 bg-green-50 dark:bg-green-950'
                                => in_array((string) $event->id, array_map('strval', $eventIds), true),
                            'border-zinc-200 dark:border-zinc-700'
                                => !in_array((string) $event->id, array_map('strval', $eventIds), true),
                        ])
                    >

                        <label class="flex cursor-pointer
                                      items-center gap-3">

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
                                    {{ $event->starts_at->format('d M Y') }}
                                </flux:text>

                            </div>

                            <flux:badge>
                                {{ ucfirst($event->status) }}
                            </flux:badge>

                        </label>

                        @if (in_array((string) $event->id, array_map('strval', $eventIds), true))

                            <div class="mt-4">

                                <flux:input
                                    label="Talk title"
                                    wire:model="talkTitles.{{ $event->id }}"
                                    placeholder="Title of the speaker's talk"
                                />

                            </div>

                        @endif

                    </div>

                @empty

                    <div class="rounded-xl border border-dashed
                                border-zinc-300 p-6 text-center">

                        <flux:text>
                            No events available.
                        </flux:text>

                    </div>

                @endforelse

            </div>

            <flux:error name="eventIds" />
            <flux:error name="eventIds.*" />

        </div>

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