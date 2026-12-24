 {{-- Talks & Sessions --}}
    <section class="rounded-xl border border-zinc-200
                    dark:border-zinc-700 overflow-hidden">

        <div class="flex flex-wrap items-center
                    justify-between gap-4 p-6
                    border-b border-zinc-200
                    dark:border-zinc-700">

            <div>

                <flux:heading size="lg">
                    {{ __('Talks & Sessions') }}
                </flux:heading>

                <flux:text size="sm">
                    {{ __('Manage the programme and its associated speakers.') }}
                </flux:text>

            </div>

            <flux:badge>
                {{ trans_choice(':count sessions', $this->assignedTalks->count()) }}
            </flux:badge>

        </div>

        {{-- Add existing Talk --}}
        <div class="p-6 border-b border-zinc-200
                    dark:border-zinc-700">

            <form wire:submit="attachTalk" class="space-y-4">

                <flux:heading>
                    {{ __('Add an existing talk') }}
                </flux:heading>

                <flux:input
                    wire:model.live.debounce.300ms="talkSearch"
                    icon="magnifying-glass"
                    :placeholder="__('Search by talk title or speaker...')"
                />

                <div class="flex flex-wrap items-end gap-3">

                    <div class="min-w-0 flex-1">

                        <flux:select
                            wire:model.live="talkId"
                            :label="__('Available talks')"
                        >

                            <flux:select.option value="">
                                {{ __('Select a talk') }}
                            </flux:select.option>

                            @foreach ($this->availableTalks as $availableTalk)

                                <flux:select.option
                                    value="{{ $availableTalk->id }}"
                                >
                                    {{ $availableTalk->title }}

                                    @if ($availableTalk->speakers->isNotEmpty())
                                        — {{ $availableTalk->speakers
                                            ->pluck('name')->join(', ') }}
                                    @endif

                                </flux:select.option>

                            @endforeach

                        </flux:select>

                    </div>

                    <flux:button
                        type="submit"
                        variant="primary"
                        icon="plus"
                        :disabled="$talkId === ''"
                        wire:loading.attr="disabled"
                        wire:target="attachTalk"
                    >
                        {{ __('Add talk') }}
                    </flux:button>

                </div>

                @if ($this->availableTalks->isEmpty())

                    <flux:text size="sm">
                        {{ __('No available unassigned talks match your search.') }}
                    </flux:text>

                @endif

                <a
                    href="{{ route('admin.talks.create') }}"
                    wire:navigate
                    class="inline-block text-sm font-medium hover:underline"
                >
                    + Create a new talk
                </a>

            </form>

        </div>

        {{-- Assigned Talks --}}
        <div class="divide-y divide-zinc-200
                    dark:divide-zinc-700">

            @forelse ($this->assignedTalks as $talk)

                <div
                    wire:key="event-talk-{{ $talk->id }}"
                    class="flex flex-wrap items-start gap-4 p-6"
                >

                    {{-- Talk imagery --}}
                    @if ($talk->image_url)

                        <img
                            src="{{ $talk->image_url }}"
                            alt="{{ $talk->title }}"
                            class="size-16 shrink-0 rounded-xl object-cover"
                        />

                    @else

                        <div class="flex size-16 shrink-0
                                    items-center justify-center
                                    rounded-xl bg-zinc-100
                                    dark:bg-zinc-800">

                            <flux:icon.microphone class="size-7" />

                        </div>

                    @endif

                    {{-- Talk details --}}
                    <div class="min-w-0 flex-1 space-y-2">

                        <a
                            href="{{ route('admin.talks.show', $talk) }}"
                            wire:navigate
                            class="font-semibold hover:underline"
                        >
                            {{ $talk->title }}
                        </a>

                        <div class="flex flex-wrap gap-2">

                            <flux:badge
                                :color="match ($talk->status) {
                                    'published' => 'green',
                                    'cancelled' => 'red',
                                    default => 'zinc',
                                }"
                            >
                                {{ __(ucfirst($talk->status)) }}
                            </flux:badge>

                            <flux:badge>
                                {{ __(ucfirst($talk->type)) }}
                            </flux:badge>

                        </div>

                        {{-- Schedule --}}
                        @if ($talk->starts_at)

                            <flux:text size="sm">
                                {{ $talk->starts_at->format('d M Y, H:i') }}
                            </flux:text>

                        @endif

                        {{-- Effective Venue --}}
                        <div class="flex items-center gap-2">

                            <flux:icon.map-pin class="size-4 text-zinc-500" />

                            <flux:text size="sm">

                                {{ $talk->venue?->name
                                    ?? $event->venueRecord?->name
                                    ?? 'No venue assigned' }}

                                @if (!$talk->venue && $event->venueRecord)
                                    (inherited)
                                @endif

                                @if ($talk->stage)
                                    · {{ $talk->stage }}
                                @endif

                            </flux:text>

                        </div>

                        {{-- Associated Speakers --}}
                        <div class="flex flex-wrap items-center gap-3 pt-2">

                            @forelse ($talk->speakers as $speaker)

                                <a
                                    href="{{ route('admin.speakers.edit', $speaker) }}"
                                    wire:navigate
                                    class="flex items-center gap-2"
                                >

                                    @if ($speaker->image_url)

                                        <img
                                            src="{{ $speaker->image_url }}"
                                            alt="{{ $speaker->name }}"
                                            class="size-8 rounded-full object-cover"
                                        />

                                    @else

                                        <flux:avatar
                                            size="sm"
                                            :name="$speaker->name"
                                        />

                                    @endif

                                    <div>

                                        <div class="text-sm font-medium">
                                            {{ $speaker->name }}
                                        </div>

                                        <div class="text-xs text-zinc-500">
                                            {{ $speaker->role }}
                                        </div>

                                    </div>

                                </a>

                            @empty

                                <flux:text size="sm">
                                    {{ __('No speakers assigned.') }}
                                </flux:text>

                            @endforelse

                        </div>

                    </div>

                    {{-- Actions --}}
                    <div class="flex gap-2">

                        <flux:button
                            size="sm"
                            icon="pencil-square"
                            :href="route('admin.talks.edit', $talk)"
                            wire:navigate
                        >
                            {{ __('Edit') }}
                        </flux:button>

                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="minus-circle"
                            wire:click="detachTalk({{ $talk->id }})"
                            wire:confirm="{{ __('Remove this talk from the event and return it to draft? The talk and speakers will be preserved.') }}"
                            aria-label="{{ __('Remove talk from event') }}"
                        />

                    </div>

                </div>

            @empty

                <div class="p-12 text-center space-y-3">

                    <flux:icon.microphone
                        class="mx-auto size-10 text-zinc-400"
                    />

                    <flux:heading>
                        {{ __('No talks assigned yet') }}
                    </flux:heading>

                    <flux:text>
                        {{ __('Select an existing talk above to begin building the event programme.') }}
                    </flux:text>

                </div>

            @endforelse

        </div>

    </section>