<div class="space-y-6">

    {{-- Header --}}

    <div class="flex items-start justify-between gap-4">

        <div class="space-y-2">

            <div class="flex items-center gap-2">

                <flux:badge size="sm">
                    {{ str($talk->type)->headline() }}
                </flux:badge>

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

            </div>

            <flux:heading size="xl">
                {{ $talk->title }}
            </flux:heading>

            <flux:subheading>
                {{ $talk->event?->title ?? 'Unassigned' }}
            </flux:subheading>

        </div>

        <div class="flex gap-2">

            <flux:button
                variant="ghost"
                icon="arrow-left"
                :href="route('admin.talks.index')"
                wire:navigate
            >
                {{ __('Back') }}
            </flux:button>

            <flux:button
                variant="primary"
                icon="pencil-square"
                :href="route('admin.talks.edit', $talk)"
                wire:navigate
            >
                {{ __('Edit talk') }}
            </flux:button>

        </div>

    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">

        {{-- Main content --}}

        <div class="space-y-6 lg:col-span-2">

            @if ($talk->image_url)
                <img
                    src="{{ $talk->image_url }}"
                    alt="{{ $talk->title }}"
                    class="aspect-video w-full rounded-xl object-cover"
                />
            @endif

            {{-- Description --}}

            <div class="space-y-4 rounded-xl border border-zinc-200
                        p-6 dark:border-zinc-700">

                <flux:heading size="lg">
                    {{ __('About this talk') }}
                </flux:heading>

                @if ($talk->excerpt)
                    <p class="font-medium">
                        {{ $talk->excerpt }}
                    </p>
                @endif

                <div class="whitespace-pre-line text-sm leading-relaxed
                            text-zinc-600 dark:text-zinc-300">
                    {{ $talk->description ?: 'No description provided.' }}
                </div>

            </div>

            {{-- Speakers --}}

            <div class="space-y-4 rounded-xl border border-zinc-200
                        p-6 dark:border-zinc-700">

                <flux:heading size="lg">
                    {{ __('Speakers') }}
                </flux:heading>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">

                    @forelse ($talk->speakers as $speaker)

                        <a
                            href="{{ route('admin.speakers.edit', $speaker) }}"
                            wire:navigate
                            class="flex items-center gap-4 py-4"
                        >

                            @if ($speaker->image_url)
                                <img
                                    src="{{ $speaker->image_url }}"
                                    alt=""
                                    class="size-12 rounded-full object-cover"
                                />
                            @else
                                <flux:avatar :name="$speaker->name" />
                            @endif

                            <div class="flex-1">

                                <div class="font-semibold">
                                    {{ $speaker->name }}
                                </div>

                                <div class="text-sm text-zinc-500">
                                    {{ $speaker->role }}
                                </div>

                            </div>

                            <flux:icon.chevron-right
                                class="size-4 text-zinc-400"
                            />

                        </a>

                    @empty

                        <p class="py-4 text-sm text-zinc-500">
                            No speakers assigned.
                        </p>

                    @endforelse

                </div>

            </div>

            {{-- Recording --}}

            @if ($talk->recording_url)

                <div class="space-y-4 rounded-xl border border-zinc-200
                            p-6 dark:border-zinc-700">

                    <flux:heading size="lg">
                        {{ __('Recording') }}
                    </flux:heading>

                    <flux:button
                        icon="play"
                        :href="$talk->recording_url"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        {{ __('View recording') }}
                    </flux:button>

                </div>

            @endif

        </div>

        {{-- Sidebar --}}

        <div class="space-y-6">

            <div class="space-y-4 rounded-xl border border-zinc-200
                        p-6 dark:border-zinc-700">

                <flux:heading size="lg">
                    {{ __('Event') }}
                </flux:heading>

                <a
                    href="{{ route('admin.events.show', $talk->event) }}"
                    wire:navigate
                    class="flex items-center justify-between gap-3"
                >

                    <div class="text-sm font-medium">
                        {{ $talk->event->title }}
                    </div>

                    <flux:icon.chevron-right
                        class="size-4 text-zinc-400"
                    />

                </a>

            </div>

            <div class="space-y-5 rounded-xl border border-zinc-200
                        p-6 dark:border-zinc-700">

                <flux:heading size="lg">
                    {{ __('Schedule') }}
                </flux:heading>

                <div>
                    <flux:label>Stage / Room</flux:label>

                    <p class="mt-1 text-sm">
                        {{ $talk->stage ?: 'TBC' }}
                    </p>
                </div>

                <div>
                    <flux:label>Starts at</flux:label>

                    <p class="mt-1 text-sm">
                        {{ $talk->starts_at?->format('d M Y, H:i') ?? 'TBC' }}
                    </p>
                </div>

                <div>
                    <flux:label>Ends at</flux:label>

                    <p class="mt-1 text-sm">
                        {{ $talk->ends_at?->format('d M Y, H:i') ?? 'TBC' }}
                    </p>
                </div>

                @if ($talk->starts_at && $talk->ends_at)
                    <div>
                        <flux:label>Duration</flux:label>

                        <p class="mt-1 text-sm">
                            {{ (int) $talk->starts_at->diffInMinutes($talk->ends_at) }}
                            minutes
                        </p>
                    </div>
                @endif

            </div>

        </div>

    </div>

</div>