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
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;


return new class extends Component
{
    use WithFileUploads;

    public $portrait = null;

    
    public ?Speaker $speaker = null;

    public string $activeTab = 'profile';
    public string $status = 'draft';

    public bool $is_featured = false;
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
        $this->status = $speaker->status;

        $this->is_featured = (bool) $speaker->is_featured;
        $this->name = $speaker->name;
        $this->role = $speaker->role ?? '';
        $this->bio = $speaker->bio ?? '';
        $this->imageUrl = $speaker->getRawOriginal('image_url') ?? '';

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

    public function updatedPortrait(): void
    {
        $this->validateOnly('portrait', [
            'portrait' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);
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
                'status' => [
                    'required',
                    'in:draft,published,private',
                ],

                'is_featured' => 'boolean',
                'portrait' => [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],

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

        // Configure media storage.

        $diskName = config('filesystems.media_disk', 'public');
        $disk = Storage::disk($diskName);

        $oldImagePath = $this->speaker?->image_path;
        $newImagePath = null;

        // Upload the new portrait, if supplied.

        if ($this->portrait) {

            try {

                $newImagePath = $this->portrait->store(
                    'speakers',
                    $diskName
                );

            } catch (\Throwable $exception) {

                report($exception);

            }

            if (!$newImagePath) {

                $this->activeTab = 'profile';

                $this->addError(
                    'portrait',
                    'Unable to upload the speaker portrait.'
                );

                return;
            }
        }

        // Save speaker and relationships.

        try {

            $this->speaker = DB::transaction(function () use ($newImagePath) {

                $payload = [
                    'name' => $this->name,
                    'role' => $this->role ?: null,
                    'bio' => $this->bio ?: null,
                    'image_url' => $this->imageUrl ?: null,
                    'status' => $this->status,

                    'is_featured' => $this->is_featured,

                    'speaker_category_id' =>
                        $this->categoryId === ''
                            ? null
                            : (int) $this->categoryId,

                    'social_links' => array_filter(
                        $this->socialLinks,
                        fn ($value) => filled($value)
                    ),
                ];

                // Only replace the image path if a new image
                // has been successfully uploaded.

                if ($newImagePath) {
                    $payload['image_path'] = $newImagePath;
                }

                $speaker = $this->speaker ?? new Speaker();

                $speaker->fill($payload);
                $speaker->save();

                // Preserve existing legacy event assignments
                // and talk titles.

                $existingAssignments = $speaker->events()
                    ->get()
                    ->keyBy('id');

                $assignments = [];

                foreach ($this->eventIds as $eventId) {

                    $assignments[$eventId] = [
                        'talk_title' => $existingAssignments
                            ->get($eventId)?->pivot->talk_title,
                    ];
                }

                $speaker->events()->sync($assignments);

                // Synchronise talk relationships.

                $speaker->talks()->sync($this->talkIds);

                return $speaker;
            });

        } catch (\Throwable $exception) {

            // Remove the uploaded file if saving failed.

            if ($newImagePath) {

                try {

                    $disk->delete($newImagePath);

                } catch (\Throwable $cleanupException) {

                    report($cleanupException);

                }
            }

            throw $exception;
        }

        // Remove the previous portrait after a successful save.

        if (
            $newImagePath &&
            $oldImagePath &&
            $oldImagePath !== $newImagePath &&
            str_starts_with($oldImagePath, 'speakers/')
        ) {

            try {

                $disk->delete($oldImagePath);

            } catch (\Throwable $exception) {

                report($exception);

            }
        }

        session()->flash('success', 'Speaker saved.');

        return $this->redirectRoute(
            'admin.speakers.index',
            navigate: true
        );
    }
};