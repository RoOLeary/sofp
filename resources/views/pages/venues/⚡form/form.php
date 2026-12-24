<?php

use App\Models\Venue;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

return new class extends Component
{
    public ?Venue $venue = null;

    public string $name = '';
    public string $slug = '';
    public string $address = '';
    public string $accessibility = '';
    public string $directions = '';
    public string $information = '';
    public string $latitude = '';
    public string $longitude = '';

    public function mount(?Venue $venue = null): void
    {
        Gate::authorize('access-ticketing-admin');

        if (!$venue?->exists) {
            return;
        }

        $this->venue = $venue;

        $this->name = $venue->name;
        $this->slug = $venue->slug;
        $this->address = $venue->address ?? '';
        $this->accessibility = $venue->accessibility ?? '';
        $this->directions = $venue->directions ?? '';
        $this->information = $venue->information ?? '';

        $this->latitude = (string) ($venue->latitude ?? '');
        $this->longitude = (string) ($venue->longitude ?? '');
    }

    public function generateSlug(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->slug = Str::slug($this->name);
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

        $this->name = trim($this->name);

        if (blank($this->slug)) {
            $this->slug = Str::slug($this->name);
        }

        $this->validate([
            'name' => 'required|string|max:255',

            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('venues', 'slug')
                    ->ignore($this->venue?->id),
            ],

            'address' => 'nullable|string',
            'accessibility' => 'nullable|string',
            'directions' => 'nullable|string',
            'information' => 'nullable|string',

            'latitude' => [
                'nullable',
                'required_with:longitude',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'nullable',
                'required_with:latitude',
                'numeric',
                'between:-180,180',
            ],
        ]);

        $venue = $this->venue ?? new Venue();

        $venue->fill([
            'name' => $this->name,
            'slug' => $this->slug,
            'address' => $this->address ?: null,
            'accessibility' => $this->accessibility ?: null,
            'directions' => $this->directions ?: null,
            'information' => $this->information ?: null,

            'latitude' => filled($this->latitude)
                ? (float) $this->latitude
                : null,

            'longitude' => filled($this->longitude)
                ? (float) $this->longitude
                : null,
        ]);

        $venue->save();

        session()->flash('success', __('Venue saved.'));

        return $this->redirectRoute(
            'admin.venues.index',
            navigate: true
        );
    }
};