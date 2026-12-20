<?php

use App\Models\Event;
use App\Models\Speaker;
use App\Models\SpeakerCategory;
use App\Models\Talk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component
{
    public ?Speaker $speaker = null;

    public string $activeTab = 'profile';

    public string $name = '';
    public string $role = '';
    public string $bio = '';
    public string $imageUrl = '';
    public string $categoryId = '';

    public array $eventIds = [];
    public array $talkIds = [];

    public array $socialLinks = [
        'website' => '',
        'linkedin' => '',
        'instagram' => '',
        'bluesky' => '',
        'x' => '',
        'github' => '',
        'youtube' => '',
    ];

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

    #[Computed]
    public function talks()
    {
        Gate::authorize('access-ticketing-admin');

        return Talk::query()
            ->with('event')
            ->orderBy('starts_at')
            ->orderBy('title')
            ->get();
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

        $this->socialLinks = array_replace(
            $this->socialLinks,
            $speaker->social_links ?? []
        );

        $this->eventIds = $speaker->events()
            ->pluck('events.id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->talkIds = $speaker->talks()
            ->pluck('talks.id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

        try {
            $this->validate([
                'name' => 'required|string|max:255',
                'role' => 'nullable|string|max:255',
                'bio' => 'nullable|string',
                'imageUrl' => 'nullable|url:http,https|max:2048',
                'categoryId' => 'nullable|integer|exists:speaker_categories,id',

                'socialLinks' => 'array:website,linkedin,instagram,bluesky,x,github,youtube',
                'socialLinks.*' => 'nullable|url:http,https|max:2048',

                'eventIds' => 'array',
                'eventIds.*' => 'integer|distinct|exists:events,id',

                'talkIds' => 'array',
                'talkIds.*' => 'integer|distinct|exists:talks,id',
            ]);
        } catch (ValidationException $exception) {

            $field = array_key_first($exception->errors());

            $this->activeTab = match (true) {
                str_starts_with($field, 'socialLinks') => 'social',
                str_starts_with($field, 'talkIds'),
                str_starts_with($field, 'eventIds') => 'appearances',
                default => 'profile',
            };

            throw $exception;
        }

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

                'social_links' => array_filter(
                    $this->socialLinks,
                    fn ($value) => filled($value)
                ),
            ];

            if ($this->speaker?->exists) {

                $this->speaker->update($payload);

            } else {

                $this->speaker = Speaker::create($payload);

            }

            // Preserve existing legacy event assignments and titles.
            $existingAssignments = $this->speaker->events()
                ->get()
                ->keyBy('id');

            $assignments = [];

            foreach ($this->eventIds as $eventId) {
                $assignments[$eventId] = [
                    'talk_title' => $existingAssignments
                        ->get($eventId)?->pivot->talk_title,
                ];
            }

            $this->speaker->events()->sync($assignments);

            // New talk relationships.
            $this->speaker->talks()->sync($this->talkIds);
        });

        session()->flash('success', 'Speaker saved.');

        return $this->redirectRoute(
            'admin.speakers.index',
            navigate: true
        );
    }
};