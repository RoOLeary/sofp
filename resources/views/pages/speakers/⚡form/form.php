<?php

use App\Models\Event;
use App\Models\Speaker;
use App\Models\SpeakerCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component
{
    public ?Speaker $speaker = null;

    public string $name = '';
    public string $role = '';
    public string $bio = '';
    public string $imageUrl = '';
    public string $categoryId = '';

    public array $eventIds = [];
    public array $talkTitles = [];

    #[Computed]
    public function categories()
    {
        Gate::authorize('access-ticketing-admin');

        return SpeakerCategory::orderBy('name')->get();
    }

    #[Computed]
    public function events()
    {
        Gate::authorize('access-ticketing-admin');

        return Event::orderBy('starts_at')->get();
    }

    public function mount(?Speaker $speaker = null): void
    {
        Gate::authorize('access-ticketing-admin');

        if (!$speaker?->exists) {
            return;
        }

        $this->speaker = $speaker;

        $this->name = $speaker->name;
        $this->role = $speaker->role ?? '';
        $this->bio = $speaker->bio ?? '';
        $this->imageUrl = $speaker->image_url ?? '';

        $this->categoryId = (string) (
            $speaker->speaker_category_id ?? ''
        );

        foreach ($speaker->events as $event) {

            $this->eventIds[] = (string) $event->id;

            $this->talkTitles[$event->id] =
                $event->pivot->talk_title ?? '';
        }
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

        $this->validate([
            'name' => 'required|string|max:255',
            'role' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'imageUrl' => 'nullable|url:http,https|max:2048',
            'categoryId' => 'nullable|integer|exists:speaker_categories,id',
            'eventIds' => 'array',
            'eventIds.*' => 'integer|distinct|exists:events,id',
            'talkTitles' => 'array',
            'talkTitles.*' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () {

            $payload = [
                'name' => $this->name,
                'role' => $this->role ?: null,
                'bio' => $this->bio ?: null,
                'image_url' => $this->imageUrl ?: null,

                'speaker_category_id' =>
                    $this->categoryId === ''
                        ? null
                        : (int) $this->categoryId,
            ];

            if ($this->speaker?->exists) {

                $this->speaker->update($payload);

            } else {

                $this->speaker = Speaker::create($payload);

            }

            $assignments = [];

            foreach ($this->eventIds as $eventId) {

                $assignments[$eventId] = [
                    'talk_title' =>
                        $this->talkTitles[$eventId] ?? null,
                ];
            }

            $this->speaker->events()->sync($assignments);
        });

        session()->flash('success', 'Speaker saved.');

        return $this->redirectRoute(
            'admin.speakers.index',
            navigate: true
        );
    }
};