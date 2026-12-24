<?php

use App\Models\EventCategory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';
    public string $slug = '';
    public string $description = '';
    public string $notice = '';

    #[Computed]
    public function categories()
    {
        return EventCategory::query()
            ->withCount('events')
            ->orderBy('name')
            ->get();
    }

    public function edit(int $id): void
    {
        $category = EventCategory::findOrFail($id);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = $category->description ?? '';

        $this->notice = '';
        $this->resetValidation();
    }

    public function save(): void
    {
        if (!$this->slug) {
            $this->slug = Str::slug($this->name);
        }

        $validated = $this->validate([
            'name' => 'required|string|max:255',

            'slug' => [
                'required',
                'alpha_dash:ascii',
                'max:255',
                Rule::unique('event_categories', 'slug')
                    ->ignore($this->editingId),
            ],

            'description' => 'nullable|string',
        ]);

        if ($this->editingId) {
            EventCategory::findOrFail($this->editingId)
                ->update($validated);
        } else {
            EventCategory::create($validated);
        }

        $this->resetForm();
        unset($this->categories);

        $this->notice = __('Category saved successfully.');
    }

    public function delete(int $id): void
    {
        $category = EventCategory::findOrFail($id);

        if ($category->events()->exists()) {
            $this->addError(
                'delete',
                __('This category is assigned to existing events.')
            );

            return;
        }

        $category->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        unset($this->categories);

        $this->notice = 'Category deleted.';
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId',
            'name',
            'slug',
            'description',
            'notice',
        ]);

        $this->resetValidation();
    }
};