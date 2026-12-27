<?php

use App\Services\Media\MediaCatalogue;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $upload = null;

    #[Computed]
    public function mediaFiles(): array
    {
        Gate::authorize('access-ticketing-admin');

        return app(MediaCatalogue::class)->files();
    }

    public function uploadAsset(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->validate([
            'upload' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            app(MediaCatalogue::class)->upload($this->upload);

            $this->reset('upload');

            unset($this->mediaFiles);

            $this->dispatch(
                'media-uploaded',
                files: $this->mediaFiles
            );

            session()->flash('media-upload-success', __('Image uploaded.'));

        } catch (\Throwable $exception) {
            report($exception);

            $this->addError(
                'upload',
                __('Unable to upload image.')
            );
        }
    }
};
?>




<div
    class="flex w-full flex-col gap-6"
    x-data="{
        query: '',
        filter: 'all',
        view: 'grid',
        sort: 'name',
        files: @js($this->mediaFiles),
        folder: 'all',
        get folders() {
            return [...new Set(this.files.map(file => file.folder))]
                .filter(Boolean).sort();
        },
        get visible() {
            return this.files.filter(file =>
                (this.filter === 'all' || file.type === this.filter)
                && (this.folder === 'all' || file.folder === this.folder)
                && file.path.toLowerCase().includes(this.query.toLowerCase())
            ).sort((a, b) => this.sort === 'size'
                ? b.bytes - a.bytes
                : a.name.localeCompare(b.name));
        },
    }"
    x-on:media-uploaded.window="files = $event.detail.files"
>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Media library') }}</flux:heading>
            <flux:subheading>
                {{ __('Manage files and media assets.') }}
            </flux:subheading>
        </div>

        <flux:modal.trigger name="upload-media">
            <flux:button variant="primary" icon="arrow-up-tray">
                {{ __('Upload') }}
            </flux:button>
        </flux:modal.trigger>
    </div>

    <flux:separator />

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="min-w-48 flex-1">
            <flux:input
                icon="magnifying-glass"
                x-model="query"
                :placeholder="__('Search files...')"
            />
        </div>

        <div class="flex items-center gap-1">
            <button type="button"
                @click="view = 'grid'"
                :aria-pressed="view === 'grid'"
                aria-label="{{ __('Grid view') }}"
                :class="view === 'grid' ? 'bg-zinc-200 dark:bg-zinc-700' : ''"
                class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                <flux:icon.squares-2x2 class="size-5" />
            </button>

            <button type="button"
                @click="view = 'list'"
                :aria-pressed="view === 'list'"
                aria-label="{{ __('List view') }}"
                :class="view === 'list' ? 'bg-zinc-200 dark:bg-zinc-700' : ''"
                class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                <flux:icon.list-bullet class="size-5" />
            </button>
        </div>

        <flux:select x-model="sort" class="max-w-48">
            <flux:select.option value="name">
                {{ __('Sort by name') }}
            </flux:select.option>
            <flux:select.option value="size">
                {{ __('Sort by size') }}
            </flux:select.option>
        </flux:select>
    </div>

    {{-- Storage folders --}}
    <div class="flex flex-wrap items-center gap-2">
        <flux:icon.folder class="size-5 text-zinc-400" />

        <button
            type="button"
            @click="folder = 'all'"
            :class="folder === 'all'
                ? 'bg-zinc-200 dark:bg-zinc-700'
                : 'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
            class="rounded-lg px-3 py-2 text-sm"
        >
            {{ __('All folders') }}
        </button>

        <template x-for="directory in folders" :key="directory">
            <button
                type="button"
                @click="folder = directory"
                :class="folder === directory
                    ? 'bg-zinc-200 dark:bg-zinc-700'
                    : 'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
            >
                <flux:icon.folder class="size-4" />
                <span x-text="directory"></span>
            </button>
        </template>
    </div>

    {{-- File type filters --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach([
            'all' => 'All files',
            'image' => 'Images',
            'audio' => 'Audio',
            'video' => 'Videos',
            'document' => 'Documents',
        ] as $key => $label)
            <button
                type="button"
                @click="filter = '{{ $key }}'"
                :aria-pressed="filter === '{{ $key }}'"
                :class="filter === '{{ $key }}'
                    ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                    : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700'"
                class="rounded-lg px-4 py-2 text-sm font-medium transition-colors"
            >
                {{ __($label) }}
            </button>
        @endforeach
    </div>

    {{-- Asset cards --}}
    <div
        :class="view === 'grid'
            ? 'grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5'
            : 'flex flex-col gap-2'"
    >
        <template x-for="file in visible" :key="file.id">
            <div
                :class="[
                    view === 'grid' ? 'flex flex-col gap-3' : 'flex items-center gap-4',
                ]"
                class="group relative min-w-0 rounded-xl border border-zinc-200
                    bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900"
            >
                <div
                    :class="[
                        view === 'grid' ? 'aspect-video w-full' : 'size-16 shrink-0',
                        {
                            'bg-zinc-100 text-zinc-500 dark:bg-zinc-800': file.type === 'image',
                            'bg-indigo-100 text-indigo-600 dark:bg-indigo-950': file.type === 'audio',
                            'bg-purple-100 text-purple-600 dark:bg-purple-950': file.type === 'video',
                            'bg-rose-100 text-rose-600 dark:bg-rose-950': file.type === 'document'
                        }
                    ]"
                    class="relative flex items-center justify-center rounded-lg"
                >
                    <template x-if="file.type === 'image'">
                        <div class="absolute inset-0 overflow-hidden rounded-lg">
                            <img
                                :src="file.thumbnail_url || file.url"
                                :alt="file.name"
                                loading="lazy"
                                class="size-full object-contain"
                                x-on:error="$el.style.display = 'none'; $el.nextElementSibling.style.display = 'flex'"
                            />
                            <div
                                style="display: none"
                                class="absolute inset-0 items-center justify-center"
                            >
                                <flux:icon.photo class="size-10" />
                            </div>
                        </div>
                    </template>
                    <div x-show="file.type === 'audio'">
                        <flux:icon.musical-note class="size-10" />
                    </div>
                    <div x-show="file.type === 'video'">
                        <flux:icon.video-camera class="size-10" />
                    </div>
                    <div x-show="file.type === 'document'">
                        <flux:icon.document-text class="size-10" />
                    </div>

                    <span
                        class="absolute bottom-2 end-2 rounded bg-black/70 px-2 py-1 text-[10px] font-medium text-white"
                        x-text="file.ext"
                    ></span>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium" x-text="file.name"></div>
                    <div class="mt-1 text-xs text-zinc-500" x-text="file.size"></div>
                    <div class="mt-1 truncate text-xs text-zinc-400"
                        x-text="file.folder"></div>
                    <a
                        :href="file.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-2 inline-flex items-center gap-1 text-xs text-accent-content hover:underline"
                    >
                        {{ __('Open file') }}
                        <flux:icon.arrow-top-right-on-square class="size-3" />
                    </a>
                </div>
            </div>
        </template>
    </div>

    <div x-show="visible.length === 0" x-cloak
        class="rounded-xl border border-dashed border-zinc-300 p-12 text-center dark:border-zinc-700">
        <flux:icon.folder-open class="mx-auto mb-3 size-8 text-zinc-400" />
        <flux:heading>{{ __('No files found') }}</flux:heading>
    </div>

    <div class="flex items-center gap-2 text-sm text-zinc-500">
        <span x-text="visible.length"></span>
        <span>{{ __('Files') }}</span>
        <span>·</span>
        <span>{{ __('Total storage') }}:</span>
        <span x-text="(files.reduce((sum, file) => sum + file.bytes, 0) / 1048576).toFixed(2) + ' MB'"></span>
        <span>·</span>
        <span>{{ config('filesystems.media_disk', 'public') }}</span>
    </div>


    <flux:modal name="upload-media" class="w-full max-w-xl">
        <div class="space-y-5">

            <flux:heading size="lg">
                {{ __('Upload image') }}
            </flux:heading>

            <input type="file"
                wire:model="upload"
                accept="image/jpeg,image/png,image/webp"
                class="block w-full text-sm
                    file:me-3 file:rounded-lg file:border-0
                    file:bg-zinc-100 file:px-4 file:py-2
                    dark:file:bg-zinc-800 dark:file:text-white"
            />

            <flux:text>JPG, PNG, WebP · 5 MB</flux:text>

            <flux:error name="upload" />

            @if(session('media-upload-success'))
                <flux:text class="text-green-600">
                    {{ session('media-upload-success') }}
                </flux:text>
            @endif

            <div class="flex justify-end gap-2">

                <flux:modal.close>
                    <flux:button>{{ __('Close') }}</flux:button>
                </flux:modal.close>

                <flux:button
                    variant="primary"
                    wire:click="uploadAsset"
                    wire:loading.attr="disabled"
                    wire:target="upload,uploadAsset"
                    :disabled="!$upload"
                >
                    {{ __('Upload') }}
                </flux:button>

            </div>

        </div>
    </flux:modal>
</div>
