<?php

use App\Models\Event;
use App\Models\EventCategory;
use Livewire\Attributes\Computed;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

return new class extends Component
{
    public ?Event $event = null;

    public string $title = '';
    public string $slug = '';
    public string $description = '';
    public string $venue = '';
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
        return EventCategory::orderBy('name')->get();
    }

    public function mount(?Event $event = null): void
    {
        if ($event?->exists) {

            $this->event = $event;

            $this->title = $event->title;
            $this->slug = $event->slug;
            $this->description = $event->description ?? '';
            $this->venue = $event->venue ?? '';
            $this->location = $event->location ?? '';
            $this->status = $event->status ?? 'draft';
            $this->image_url = $event->image_url ?? '';
            $this->link = $event->link ?? '';
            $this->capacity = (string) ($event->capacity ?? '');

            $this->eventCategoryId = (string) (
                $event->event_category_id ?? ''
            );

            $this->starts_at = $event->starts_at
                ->format('Y-m-d\TH:i');

            $this->ends_at = $event->ends_at
                ?->format('Y-m-d\TH:i') ?? '';
        }
    }

    public function save()
    {
        // Generate a slug if one hasn't been provided.

        if (!$this->slug) {
            $this->slug = Str::slug($this->title);
        }

        // Validate all form fields in one operation.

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

            'venue' => 'nullable|string|max:255',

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
                Rule::in([
                    'draft',
                    'published',
                ]),
            ],

            'image_url' => 'nullable|url:http,https|max:255',
            'link' => 'nullable|url:http,https|max:255',
            'capacity' => 'nullable|integer|min:1',

            

        ]);

        // Convert the Livewire form property to the database column.

        $validated['event_category_id'] =
            $this->eventCategoryId === ''
                ? null
                : (int) $this->eventCategoryId;

        unset($validated['eventCategoryId']);

        // Normalise optional fields.

       // Normalise optional fields.

        $validated['ends_at'] = $validated['ends_at'] ?: null;
        $validated['description'] = $this->description ?: null;
        $validated['venue'] = $this->venue ?: null;
        $validated['location'] = $this->location ?: null;
        $validated['image_url'] = $this->image_url ?: null;
        $validated['link'] = $this->link ?: null;

        $validated['capacity'] = $this->capacity === ''
            ? null
            : (int) $this->capacity;

        // Create or update the event.

        if ($this->event?->exists) {

            $this->event->update($validated);

        } else {

            Event::create($validated);

        }

        session()->flash('success', 'Event saved.');

        return $this->redirectRoute(
            'admin.events.index',
            navigate: true
        );
    }
};