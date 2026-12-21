<?php

use App\Models\Event;
use App\Models\Speaker;
use App\Models\Talk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Venue;

new class extends Component
{
    use WithFileUploads;

    public ?Talk $talk = null;
    public $cover = null;

    public string $event_id = '';
    public string $venue_id = '';
    public string $venueSearch = '';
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
        $this->venue_id = (string) ($talk->venue_id ?? '');
        $this->title = $talk->title;
        $this->excerpt = $talk->excerpt ?? '';
        $this->description = $talk->description ?? '';
        $this->type = $talk->type;
        $this->stage = $talk->stage ?? '';
        $this->image_url = $talk->getRawOriginal('image_url') ?? '';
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
        Gate::authorize('access-ticketing-admin');

        return Event::query()
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    #[Computed]
    public function speakers()
    {
        Gate::authorize('access-ticketing-admin');

        return Speaker::query()
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function venues()
    {
        Gate::authorize('access-ticketing-admin');

        return Venue::query()
            ->when($this->venueSearch !== '', function ($query) {
                $query->where(function ($query) {
                    $query->where(
                        'name',
                        'like',
                        "%{$this->venueSearch}%"
                    );

                    if ($this->venue_id !== '') {
                        $query->orWhere('id', $this->venue_id);
                    }
                });
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function eventVenue(): ?Venue
    {
        Gate::authorize('access-ticketing-admin');

        if ($this->event_id === '') {
            return null;
        }

        return Event::query()
            ->with('venueRecord')
            ->find($this->event_id)
            ?->venueRecord;
    }

    private function coverRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
    }

    public function updatedCover(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->validateOnly('cover', [
            'cover' => $this->coverRules(),
        ]);
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

        $validated = $this->validate([
            'event_id' => [
                'nullable',
                'required_if:status,published',
                'integer',
                'exists:events,id',
            ],
            'venue_id' => [
                'nullable',
                'integer',
                'exists:venues,id',
            ],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:talk,keynote,panel,workshop,fireside,other'],
            'stage' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'url:http,https', 'max:255'],
            'recording_url' => ['nullable', 'url', 'max:255'],
            'starts_at' => ['nullable', 'required_with:ends_at', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['required', 'in:draft,published,cancelled'],
            'speakerIds' => ['array'],
            'speakerIds.*' => ['exists:speakers,id'],
            'cover' => $this->coverRules(),
        ]);

        $talk = $this->talk ?? new Talk();
        $oldImagePath = $talk->getRawOriginal('image_path');
        $newImagePath = null;
        $diskName = config('filesystems.media_disk', 'public');

        if ($this->cover) {
            if (!$talk->isFillable('image_path')) {
                $this->addError('cover', 'Talk image storage is not configured in the model.');

                return;
            }

            try {
                $newImagePath = $this->cover->store('talks', $diskName);
            } catch (\Throwable $exception) {
                report($exception);
            }

            if (!$newImagePath) {
                $this->addError('cover', 'Unable to upload the talk cover.');

                return;
            }
        }

        try {
            $this->talk = DB::transaction(function () use ($validated, $talk, $newImagePath) {
                $data = collect($validated)
                    ->except(['speakerIds', 'cover'])
                    ->map(fn ($value) => $value === '' ? null : $value)
                    ->all();

                $data['slug'] = $this->generateSlug();

                if ($newImagePath) {
                    $data['image_path'] = $newImagePath;
                }

                $talk->fill($data);

                if (!$talk->save()) {
                    throw new \RuntimeException('Unable to save the talk.');
                }

                $talk->speakers()->sync($this->speakerIds);

                return $talk;
            });
        } catch (\Throwable $exception) {
            if ($newImagePath) {
                $this->deleteCover($newImagePath);
            }

            throw $exception;
        }

        if (
            $newImagePath &&
            $oldImagePath &&
            $oldImagePath !== $newImagePath &&
            str_starts_with($oldImagePath, 'talks/')
        ) {
            $this->deleteCover($oldImagePath);
        }

        session()->flash('success', 'Talk saved successfully.');

        return $this->redirectRoute(
            'admin.talks.index',
            navigate: true
        );
    }

    private function deleteCover(string $path): void
    {
        try {
            if (!Storage::disk(config('filesystems.media_disk', 'public'))->delete($path)) {
                report(new \RuntimeException('Unable to delete an obsolete talk cover.'));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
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
                ->where(
                    'event_id',
                    $this->event_id === ''
                        ? null
                        : (int) $this->event_id
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }
};
