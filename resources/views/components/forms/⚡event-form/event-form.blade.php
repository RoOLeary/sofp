<form wire:submit="save" class="max-w-3xl space-y-6">

    <div class="ple-form-section space-y-6">

        <flux:heading size="lg">Event details</flux:heading>

        <flux:input
            label="Event title"
            wire:model="title"
            placeholder="Beyond Tomorrow"
        />

        <flux:input
            label="Slug"
            wire:model="slug"
            placeholder="Automatically generated if left empty"
        />

        <flux:select
            label="Event category"
            wire:model="eventCategoryId"
        >
            <flux:select.option value="">
                Select a category
            </flux:select.option>

            @foreach ($this->categories as $category)

                <flux:select.option value="{{ $category->id }}">
                    {{ $category->name }}
                </flux:select.option>

            @endforeach
        </flux:select>
        <flux:textarea
            label="Description"
            wire:model="description"
            rows="6"
        />

    </div>

    <div class="rounded-xl border border-zinc-200
                p-6 dark:border-zinc-700 space-y-6">

        <flux:heading size="lg">Date and location</flux:heading>

        <div class="grid gap-4 md:grid-cols-2">

            <flux:input
                type="datetime-local"
                label="Starts at (UTC)"
                wire:model="starts_at"
            />

            <flux:input
                type="datetime-local"
                label="Ends at (UTC)"
                wire:model="ends_at"
            />

            <flux:input
                label="Venue"
                wire:model="venue"
            />

            <flux:input
                label="Location"
                wire:model="location"
            />

        </div>

    </div>

    <div class="ple-form-actions">

        <flux:button
            :href="route('admin.events.index')"
            wire:navigate
        >
            Cancel
        </flux:button>

        <flux:separator />

        <flux:heading size="lg">
            Publishing
        </flux:heading>

        <flux:select
            wire:model="status"
            label="Event status"
            description="Published events are visible in the mobile application."
        >
            <flux:select.option value="draft">
                Draft
            </flux:select.option>

            <flux:select.option value="published">
                Published
            </flux:select.option>
        </flux:select>

        <flux:button
            type="submit"
            variant="primary"
        >
            Save event
        </flux:button>

    </div>

</form>