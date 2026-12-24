<?php

use App\Models\Event;
use App\Models\Talk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Event $event;

    public string $talkId = '';

    public string $talkSearch = '';

    public function mount(Event $event): void
    {
        Gate::authorize('access-ticketing-admin');

       $this->event = $event->load('venueRecord');
    }

    #[Computed]
    public function assignedTalks()
    {
        Gate::authorize('access-ticketing-admin');

        return $this->event->talks()
            ->with(['speakers', 'venue'])
            ->orderByRaw(
                'CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END'
            )
            ->orderBy('starts_at')
            ->orderBy('title')
            ->get();
    }

    #[Computed]
    public function availableTalks()
    {
        Gate::authorize('access-ticketing-admin');

        return Talk::query()
            ->whereNull('event_id')
            ->where('status', '!=', 'cancelled')
            ->with(['speakers', 'venue'])
            ->when($this->talkSearch !== '', function ($query) {
                $query->where(function ($query) {
                    $query->where(
                        'title',
                        'like',
                        "%{$this->talkSearch}%"
                    )
                    ->orWhereHas('speakers', function ($query) {
                        $query->where(
                            'name',
                            'like',
                            "%{$this->talkSearch}%"
                        );
                    });

                    if ($this->talkId !== '') {
                        $query->orWhere('id', $this->talkId);
                    }
                });
            })
            ->orderBy('title')
            ->get();
    }

    public function attachTalk(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->validate([
            'talkId' => 'required|integer|exists:talks,id',
        ]);

        DB::transaction(function () {
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($this->event->id);

            $talk = Talk::query()
                ->lockForUpdate()
                ->findOrFail((int) $this->talkId);

            if (
                $talk->event_id !== null ||
                $talk->status === 'cancelled'
            ) {
                throw ValidationException::withMessages([
                    'talkId' => __('This talk is no longer available.'),
                ]);
            }

            // Preserve the existing slug unless it conflicts
            // with another talk assigned to this event.

            $baseSlug = $talk->slug
                ?: Str::slug($talk->title)
                ?: 'talk';

            $slug = $baseSlug;

            $counter = 2;

            while ($event->talks()
                ->where('slug', $slug)
                ->exists()) {
                $slug = Str::limit($baseSlug, 240, '')
                    . '-' . $counter++;
            }

            $talk->update([
                'event_id' => $event->id,
                'slug' => $slug,
                'status' => 'draft',
            ]);
        });

        $this->reset(['talkId', 'talkSearch']);

        unset(
            $this->assignedTalks,
            $this->availableTalks
        );

        session()->flash('success', __('Talk added to event.'));
        $this->dispatch('event-programme-updated');
    }

    public function detachTalk(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        DB::transaction(function () use ($id) {
            $talk = $this->event->talks()
                ->lockForUpdate()
                ->findOrFail($id);

            $talk->update([
                'event_id' => null,
                'status' => 'draft',
            ]);
        });

        unset(
            $this->assignedTalks,
            $this->availableTalks
        );

        session()->flash('success', __('Talk removed from event.'));
        $this->dispatch('event-programme-updated');
    }
};