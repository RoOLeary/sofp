<?php

use App\Models\SpeakerCategory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component
{
    public ?int $editingId = null;

    public string $name = '';
    public string $slug = '';

    public function mount(): void
    {
        Gate::authorize('access-ticketing-admin');
    }

    #[Computed]
    public function categories()
    {
        Gate::authorize('access-ticketing-admin');

        return SpeakerCategory::withCount('speakers')
            ->orderBy('name')
            ->get();
    }

    public function save(): void
    {
        Gate::authorize('access-ticketing-admin');

        $category = $this->editingId
            ? SpeakerCategory::findOrFail($this->editingId)
            : null;

        $this->slug = Str::slug($this->name);

        $validated = $this->validate([
            'name' => 'required|string|max:255',

            'slug' => [
                'required',
                'max:255',
                Rule::unique('speaker_categories', 'slug')
                    ->ignore($category?->id),
            ],
        ]);

        if ($category) {

            $category->update($validated);

        } else {

            SpeakerCategory::create($validated);

        }

        $this->cancelEdit();

        unset($this->categories);
    }

    public function edit(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        $category = SpeakerCategory::findOrFail($id);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'name', 'slug');

        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        $category = SpeakerCategory::findOrFail($id);

        if ($category->speakers()->exists()) {

            $this->addError(
                'delete',
                __('This category is assigned to existing speakers.')
            );

            return;
        }

        $category->delete();

        $this->resetErrorBag('delete');

        unset($this->categories);
    }
};