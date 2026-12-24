<div class="space-y-6">

    <div>
        <flux:heading size="xl">{{ __('Event Categories') }}</flux:heading>
        <flux:text>{{ __('Organise events by type.') }}</flux:text>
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
        class="space-y-4 p-5 rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
    >

        <flux:heading size="lg">
            {{ $editingId ? __('Edit category') : __('Create category') }}
        </flux:heading>

        <div class="grid gap-4 md:grid-cols-2">

            <flux:input
                :label="__('Name')"
                wire:model="name"
                :placeholder="__('Conference')"
            />

            <flux:input
                :label="__('Slug')"
                wire:model="slug"
                :placeholder="__('Automatically generated')"
            />

        </div>

        <flux:textarea
            :label="__('Description')"
            wire:model="description"
            rows="3"
        />

        <div class="flex justify-end gap-3">

            @if ($editingId)
                <flux:button
                    type="button"
                    wire:click="resetForm"
                >
                    {{ __('Cancel') }}
                </flux:button>
            @endif

            <flux:button
                variant="primary"
                type="submit"
            >
                {{ __('Save category') }}
            </flux:button>

        </div>

    </form>

    <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">{{ __('Categories') }}</flux:heading>
        </div>
        <div class="overflow-x-auto">

        <table class="w-full text-left text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="p-4">{{ __('Name') }}</th>
                    <th class="p-4">{{ __('Slug') }}</th>
                    <th class="p-4">{{ __('Events') }}</th>
                    <th class="p-4 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->categories as $category)

                    <tr wire:key="category-{{ $category->id }}" class="transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/60">

                        <td class="p-4 font-medium">
                            <div class="flex items-center gap-3">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#e85b3f]/10 text-[#e85b3f]">
                                    <flux:icon.tag class="size-5" />
                                </div>
                                <div>
                                    <div>{{ $category->name }}</div>
                                    @if ($category->description)
                                        <flux:text size="sm" class="max-w-xs line-clamp-2">{{ $category->description }}</flux:text>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="p-4">
                            <code class="rounded bg-zinc-100 px-2 py-1 text-xs dark:bg-zinc-800">{{ $category->slug }}</code>
                        </td>

                        <td class="p-4">
                            <flux:badge size="sm">{{ $category->events_count }}</flux:badge>
                        </td>

                        <td class="p-4">

                            <div class="flex justify-end gap-2">

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="pencil-square"
                                    wire:click="edit({{ $category->id }})"
                                >
                                    {{ __('Edit') }}
                                </flux:button>

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    aria-label="{{ __('Delete category') }}"
                                    wire:confirm="{{ __('Delete this category?') }}"
                                    wire:click="delete({{ $category->id }})"
                                />

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="4"
                            class="p-12 text-center text-zinc-500">
                            <flux:icon.tag class="mx-auto mb-2 size-8 text-zinc-400" />
                            No categories have been created.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        </div>
    </section>

</div>
