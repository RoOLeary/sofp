<?php

use App\Models\Event;
use App\Models\Speaker;
use App\Models\Talk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public ?Talk $talk = null;

    public string $event_id = '';
    public string $title = '';
    public string $excerpt = '';
    public string $description = '';
    public string $type = 'talk';
    public string $stage = '';
    public string $image_url = '';
    public string $recording_url = '';
    public string $starts_at = '';
    public string $ends_at = '';
    public string $status = 'draft';

    public array $speakerIds = [];

    public function mount(?Talk $talk = null): void
    {
        Gate::authorize('access-ticketing-admin');

        if (!$talk?->exists) {

            $speakerId = request()->query('speaker');

            if (
                is_string($speakerId)
                && ctype_digit($speakerId)
                && Speaker::whereKey($speakerId)->exists()
            ) {
                $this->speakerIds = [(string) $speakerId];
            }

            return;
        }

        $this->talk = $talk;

        $this->event_id = (string) $talk->event_id;
        $this->title = $talk->title;
        $this->excerpt = $talk->excerpt ?? '';
        $this->description = $talk->description ?? '';
        $this->type = $talk->type;
        $this->stage = $talk->stage ?? '';
        $this->image_url = $talk->image_url ?? '';
        $this->recording_url = $talk->recording_url ?? '';
        $this->status = $talk->status;

        $this->starts_at = $talk->starts_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->ends_at = $talk->ends_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->speakerIds = $talk->speakers()
            ->pluck('speakers.id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    #[Computed]
    public function events()
    {
        return Event::query()
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    #[Computed]
    public function speakers()
    {
        return Speaker::query()
            ->orderBy('name')
            ->get();
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

        $validated = $this->validate([
            'event_id' => ['required', 'exists:events,id'],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:talk,keynote,panel,workshop,fireside,other'],
            'stage' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'recording_url' => ['nullable', 'url', 'max:255'],
            'starts_at' => ['nullable', 'required_with:ends_at', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['required', 'in:draft,published,cancelled'],
            'speakerIds' => ['array'],
            'speakerIds.*' => ['exists:speakers,id'],
        ]);

        DB::transaction(function () use ($validated) {

            $data = collect($validated)
                ->except('speakerIds')
                ->map(fn ($value) => $value === '' ? null : $value)
                ->all();

            $data['slug'] = $this->generateSlug();

            $talk = $this->talk ?? new Talk();

            $talk->fill($data);
            $talk->save();

            $talk->speakers()->sync($this->speakerIds);

            $this->talk = $talk;
        });

        session()->flash('success', 'Talk saved successfully.');

        return $this->redirectRoute(
            'admin.talks.index',
            navigate: true
        );
    }

    private function generateSlug(): string
    {
        $baseSlug = $this->talk?->slug
            ?: Str::slug($this->title)
            ?: 'talk';

        $slug = $baseSlug;
        $counter = 2;

        while (
            Talk::query()
                ->where('event_id', $this->event_id)
                ->where('slug', $slug)
                ->when($this->talk, fn ($query) =>
                    $query->where('id', '!=', $this->talk->id)
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }
};