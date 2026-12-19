<div class="space-y-6">

    <div>
        <flux:heading size="xl">Event Categories</flux:heading>
        <flux:text>Organise events by type.</flux:text>
    </div>

    @if ($notice)
        <div class="rounded-lg bg-green-50 p-4 text-sm
                    text-green-700 dark:bg-green-950 dark:text-green-300">
            {{ $notice }}
        </div>
    @endif

    @error('delete')
        <div class="rounded-lg bg-red-50 p-4 text-sm
                    text-red-700 dark:bg-red-950 dark:text-red-300">
            {{ $message }}
        </div>
    @enderror

    <form
        wire:submit="save"
        class="max-w-3xl space-y-4 rounded-xl border
               border-zinc-200 p-6 dark:border-zinc-700"
    >

        <flux:heading size="lg">
            {{ $editingId ? 'Edit category' : 'Create category' }}
        </flux:heading>

        <div class="grid gap-4 md:grid-cols-2">

            <flux:input
                label="Name"
                wire:model="name"
                placeholder="Conference"
            />

            <flux:input
                label="Slug"
                wire:model="slug"
                placeholder="Automatically generated"
            />

        </div>

        <flux:textarea
            label="Description"
            wire:model="description"
            rows="3"
        />

        <div class="flex justify-end gap-3">

            @if ($editingId)
                <flux:button
                    type="button"
                    wire:click="resetForm"
                >
                    Cancel
                </flux:button>
            @endif

            <flux:button
                variant="primary"
                type="submit"
            >
                Save category
            </flux:button>

        </div>

    </form>

    <div class="overflow-x-auto rounded-xl border
                border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="p-4">Name</th>
                    <th class="p-4">Slug</th>
                    <th class="p-4">Events</th>
                    <th class="p-4"></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->categories as $category)

                    <tr wire:key="category-{{ $category->id }}">

                        <td class="p-4 font-medium">
                            {{ $category->name }}
                        </td>

                        <td class="p-4">
                            {{ $category->slug }}
                        </td>

                        <td class="p-4">
                            {{ $category->events_count }}
                        </td>

                        <td class="p-4">

                            <div class="flex justify-end gap-2">

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="pencil-square"
                                    wire:click="edit({{ $category->id }})"
                                >
                                    Edit
                                </flux:button>

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    wire:confirm="Delete this category?"
                                    wire:click="delete({{ $category->id }})"
                                />

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="4"
                            class="p-12 text-center text-zinc-500">
                            No categories have been created.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>