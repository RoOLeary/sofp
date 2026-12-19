<div class="max-w-3xl space-y-6">

    <div class="flex items-center justify-between">

        <div>

            <flux:heading size="xl">
                Speaker categories
            </flux:heading>

            <flux:text>
                Classify speakers by specialism or subject.
            </flux:text>

        </div>

        <flux:button
            icon="arrow-left"
            :href="route('admin.speakers.index')"
            wire:navigate
        >
            Speakers
        </flux:button>

    </div>

    <form wire:submit="save"
          class="ple-form-section space-y-4">

        <flux:heading size="lg">

            {{ $editingId ? 'Edit category' : 'New category' }}

        </flux:heading>

        <flux:input
            label="Category name"
            wire:model="name"
            placeholder="Technology"
        />

        <flux:error name="slug" />

        <div class="flex justify-end gap-2">

            @if ($editingId)

                <flux:button
                    variant="ghost"
                    wire:click="cancelEdit"
                    type="button"
                >
                    Cancel
                </flux:button>

            @endif

            <flux:button
                variant="primary"
                type="submit"
                icon="check"
            >
                Save category
            </flux:button>

        </div>

    </form>

    <flux:error name="delete" />

    <div class="rounded-xl border border-zinc-200
                divide-y divide-zinc-200
                dark:border-zinc-700 dark:divide-zinc-700">

        @forelse ($this->categories as $category)

            <div
                wire:key="category-{{ $category->id }}"
                class="flex items-center justify-between gap-4 p-4"
            >

                <div>

                    <div class="font-semibold">
                        {{ $category->name }}
                    </div>

                    <flux:text size="sm">
                        {{ $category->speakers_count }} speakers
                    </flux:text>

                </div>

                <div class="flex gap-2">

                    <flux:button
                        size="sm"
                        icon="pencil-square"
                        wire:click="edit({{ $category->id }})"
                    >
                        Edit
                    </flux:button>

                    <flux:button
                        size="sm"
                        variant="ghost"
                        icon="trash"
                        wire:click="delete({{ $category->id }})"
                        wire:confirm="Delete this category?"
                        aria-label="Delete category"
                    />

                </div>

            </div>

        @empty

            <div class="p-8 text-center">

                <flux:text>
                    No speaker categories yet.
                </flux:text>

            </div>

        @endforelse

    </div>

</div>