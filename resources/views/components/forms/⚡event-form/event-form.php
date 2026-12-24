<?php

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Venue;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

return new class extends Component
{
    use WithFileUploads;

    public ?Event $event = null;
    public $cover = null;

    public string $title = '';
    public string $slug = '';
    public string $description = '';
    public string $venueId = '';
    public string $venueSearch = '';
    public string $location = '';
    public string $starts_at = '';
    public string $ends_at = '';
    public string $eventCategoryId = '';
    public string $status = 'draft';
    public string $image_url = '';
    public string $link = '';
    public string $capacity = '';

    #[Computed]
    public function categories()
    {
        Gate::authorize('access-ticketing-admin');

        return EventCategory::orderBy('name')->get();
    }

    #[Computed]
    public function venues()
    {
        Gate::authorize('access-ticketing-admin');

        return Venue::query()
            ->when(
                $this->venueSearch !== '',
                function ($query) {

                    $query->where(function ($query) {

                        $query->where(
                            'name',
                            'like',
                            "%{$this->venueSearch}%"
                        );

                        if ($this->venueId !== '') {
                            $query->orWhere('id', (int) $this->venueId);
                        }

                    });

                }
            )
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function selectedVenue()
    {
        return $this->venues->firstWhere(
            'id',
            (int) $this->venueId
        );
    }

    public function mount(?Event $event = null): void
    {
        Gate::authorize('access-ticketing-admin');

        if (!$event?->exists) {
            return;
        }

        $this->event = $event;

        $this->title = $event->title;
        $this->slug = $event->slug;
        $this->description = $event->description ?? '';
        $this->venueId = (string) ($event->venue_id ?? '');
        $this->location = $event->location ?? '';
        $this->status = $event->status ?? 'draft';

        $this->image_url =
            $event->getRawOriginal('image_url') ?? '';

        $this->link = $event->link ?? '';
        $this->capacity = (string) ($event->capacity ?? '');

        $this->eventCategoryId = (string) (
            $event->event_category_id ?? ''
        );

        $this->starts_at = $event->starts_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->ends_at = $event->ends_at
            ?->format('Y-m-d\TH:i') ?? '';
    }

    private function coverRules(): array
    {
        return [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
        ];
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

        if (!$this->slug) {
            $this->slug = Str::slug($this->title);
        }

        $validated = $this->validate([
            'title' => 'required|string|max:255',

            'slug' => [
                'required',
                'alpha_dash:ascii',
                'max:255',
                Rule::unique('events', 'slug')
                    ->ignore($this->event?->id),
            ],

            'description' => 'nullable|string',

            'venueId' => [
                'nullable',
                'integer',
                'exists:venues,id',
            ],

            'location' => 'nullable|string|max:255',

            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',

            'eventCategoryId' => [
                'nullable',
                'integer',
                'exists:event_categories,id',
            ],

            'status' => [
                'required',
                Rule::in(['draft', 'published']),
            ],

            'image_url' => 'nullable|url:http,https|max:255',
            'link' => 'nullable|url:http,https|max:255',
            'capacity' => 'nullable|integer|min:1',
            'cover' => $this->coverRules(),
        ]);

        $venue = $this->venueId !== ''
            ? Venue::findOrFail((int) $this->venueId)
            : null;

        $validated['event_category_id'] =
            $this->eventCategoryId === ''
                ? null
                : (int) $this->eventCategoryId;

        $validated['venue_id'] = $venue?->id;

        // Preserve backwards compatibility with the current API.
        // Retain legacy venue text if the existing event has not
        // yet been migrated to a Venue relationship.

        $validated['venue'] = $venue
            ? $venue->name
            : (
                $this->event?->venue_id === null
                    ? $this->event?->venue
                    : null
            );

        unset(
            $validated['eventCategoryId'],
            $validated['venueId'],
            $validated['cover']
        );

        $validated['ends_at'] = $this->ends_at ?: null;
        $validated['description'] = $this->description ?: null;
        $validated['location'] = $this->location ?: null;
        $validated['image_url'] = $this->image_url ?: null;
        $validated['link'] = $this->link ?: null;

        $validated['capacity'] = $this->capacity === ''
            ? null
            : (int) $this->capacity;

        $event = $this->event ?? new Event();

        $oldImagePath = $event->getRawOriginal('image_path');
        $newImagePath = null;

        $diskName = config('filesystems.media_disk', 'public');

        if ($this->cover) {

            if (!$event->isFillable('image_path')) {
                $this->addError(
                    'cover',
                    __('Event image storage is not configured in the model.')
                );

                return;
            }

            try {
                $newImagePath = $this->cover->store(
                    'events',
                    $diskName
                );
            } catch (\Throwable $exception) {
                report($exception);
            }

            if (!$newImagePath) {
                $this->addError(
                    'cover',
                    __('Unable to upload the event cover.')
                );

                return;
            }

            $validated['image_path'] = $newImagePath;
        }

        try {

            $event->fill($validated);

            // Explicit relationship assignment.
            $event->venue_id = $venue?->id;

            if (!$event->save()) {
                throw new \RuntimeException(
                    'Unable to save the event.'
                );
            }

        } catch (\Throwable $exception) {

            if ($newImagePath) {
                $this->deleteCover($newImagePath);
            }

            throw $exception;
        }

        $this->event = $event;

        if (
            $newImagePath &&
            $oldImagePath &&
            $oldImagePath !== $newImagePath &&
            str_starts_with($oldImagePath, 'events/')
        ) {
            $this->deleteCover($oldImagePath);
        }

        session()->flash('success', __('Event saved.'));

        return $this->redirectRoute(
            'admin.events.index',
            navigate: true
        );
    }

    private function deleteCover(string $path): void
    {
        try {

            if (!Storage::disk(
                config('filesystems.media_disk', 'public')
            )->delete($path)) {

                report(new \RuntimeException(
                    'Unable to delete an obsolete event cover.'
                ));

            }

        } catch (\Throwable $exception) {
            report($exception);
        }
    }
};