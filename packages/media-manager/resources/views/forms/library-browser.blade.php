{{--
    Picks files of the library by browsing its folders. The tree comes with
    the field; browsing and searching happen here. Styled inline: the panel's
    compiled Tailwind does not scan the package's views.

    The open folder is "current", and the loops use "entry" and "file", never
    "folder": Alpine merges the x-for variables into "this", so a loop variable
    named like a property would hide it.
--}}
@php
    $library = $getLibrary();
    $texts = [
        'root' => __('media-manager::media-manager.root'),
        'search' => __('media-manager::media-manager.pick.search'),
        'empty' => __('media-manager::media-manager.pick.empty'),
        'uploadHere' => __('media-manager::media-manager.pick.upload_here'),
        'uploadNowhere' => __('media-manager::media-manager.pick.upload_nowhere'),
        'one' => trans_choice('media-manager::media-manager.pick.selected', 1),
        'many' => trans_choice('media-manager::media-manager.pick.selected', 2, ['count' => ':count']),
    ];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="mm-browser"
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }},
            library: @js($library),
            multiple: @js($isMultiple()),
            current: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getFolderStatePath()}')") }},
            search: '',
            get selected() { return Array.isArray(this.state) ? this.state.map(Number) : [] },
            get here() { return this.library.folders.find(f => f.id === this.current) ?? null },
            get crumbs() {
                let crumbs = []
                let id = this.current
                while (id !== null) {
                    let folder = this.library.folders.find(f => f.id === id)
                    if (! folder) break
                    crumbs.unshift(folder)
                    id = folder.parent
                }
                return crumbs
            },
            get folders() {
                return this.search ? [] : this.library.folders.filter(f => f.parent === this.current)
            },
            get files() {
                let query = this.search.trim().toLowerCase()
                return query
                    ? this.library.files.filter(f => f.name.toLowerCase().includes(query))
                    : this.library.files.filter(f => f.folder === this.current)
            },
            count(entry) {
                let ids = [entry.id]
                for (let i = 0; i < ids.length; i++) {
                    this.library.folders.filter(f => f.parent === ids[i]).forEach(f => ids.push(f.id))
                }
                return this.library.files.filter(f => ids.includes(f.folder)).length
            },
            open(id) { this.current = id; this.search = '' },
            isSelected(id) { return this.selected.includes(id) },
            toggle(id) {
                if (! this.multiple) {
                    this.state = this.isSelected(id) ? [] : [id]
                    return
                }
                this.state = this.isSelected(id) ? this.selected.filter(s => s !== id) : [...this.selected, id]
            },
        }"
    >
        <style>
            .mm-browser { display: flex; flex-direction: column; gap: .75rem; }
            .mm-browser .mm-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; }
            .mm-browser .mm-crumbs { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem; font-size: .875rem; }
            .mm-browser .mm-crumbs button { padding: .125rem .375rem; border-radius: .375rem; color: var(--gray-600); }
            .mm-browser .mm-crumbs button:hover { background: var(--gray-100); }
            .mm-browser .mm-crumbs button:last-child { color: var(--gray-950); font-weight: 600; }
            .mm-browser .mm-crumbs .mm-sep { color: var(--gray-400); }
            .mm-browser input[type=search] { width: 14rem; max-width: 100%; padding: .375rem .625rem; border-radius: .5rem; border: 1px solid var(--gray-300); background: transparent; font-size: .875rem; }
            .mm-browser .mm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(7.5rem, 1fr)); gap: .75rem; max-height: 26rem; overflow-y: auto; padding: .125rem; }
            .mm-browser .mm-item { position: relative; display: flex; flex-direction: column; align-items: center; gap: .375rem; padding: .625rem .375rem; border-radius: .75rem; border: 1px solid var(--gray-200); text-align: center; }
            .mm-browser .mm-item:hover { background: var(--gray-50); }
            .mm-browser .mm-item.mm-on { border-color: var(--primary-500); box-shadow: 0 0 0 1px var(--primary-500); background: var(--primary-50); }
            .mm-browser .mm-visual { display: flex; width: 5rem; height: 5rem; align-items: center; justify-content: center; }
            .mm-browser .mm-visual img { width: 5rem; height: 5rem; object-fit: cover; border-radius: .5rem; background: var(--gray-100); }
            .mm-browser .mm-visual svg { width: 3.75rem; height: 3.75rem; color: var(--gray-400); }
            .mm-browser .mm-folder .mm-visual svg { color: var(--primary-400); }
            .mm-browser .mm-name { display: -webkit-box; max-width: 100%; overflow: hidden; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow-wrap: anywhere; font-size: .8125rem; line-height: 1.125rem; color: var(--gray-950); }
            .mm-browser .mm-meta { font-size: .75rem; color: var(--gray-500); }
            .mm-browser .mm-check { position: absolute; inset-block-start: .375rem; inset-inline-end: .375rem; display: flex; width: 1.25rem; height: 1.25rem; align-items: center; justify-content: center; border-radius: 9999px; background: var(--primary-600); color: white; }
            .mm-browser .mm-check svg { width: .875rem; height: .875rem; }
            .mm-browser .mm-empty { padding: 2rem 0; text-align: center; font-size: .875rem; color: var(--gray-500); }
            .dark .mm-browser .mm-crumbs button { color: var(--gray-400); }
            .dark .mm-browser .mm-crumbs button:last-child, .dark .mm-browser .mm-name { color: white; }
            .dark .mm-browser .mm-crumbs button:hover, .dark .mm-browser .mm-item:hover { background: rgb(255 255 255 / .05); }
            .dark .mm-browser .mm-item { border-color: rgb(255 255 255 / .1); }
            .dark .mm-browser .mm-item.mm-on { border-color: var(--primary-400); box-shadow: 0 0 0 1px var(--primary-400); background: rgb(255 255 255 / .06); }
            .dark .mm-browser input[type=search] { border-color: rgb(255 255 255 / .15); }
        </style>

        <div class="mm-bar">
            <nav class="mm-crumbs" aria-label="{{ $texts['root'] }}">
                <button type="button" x-on:click="open(null)">{{ $texts['root'] }}</button>
                <template x-for="crumb in crumbs" :key="crumb.id">
                    <span style="display: contents">
                        <span class="mm-sep">/</span>
                        <button type="button" x-on:click="open(crumb.id)" x-text="crumb.name"></button>
                    </span>
                </template>
            </nav>

            <input type="search" x-model="search" placeholder="{{ $texts['search'] }}" aria-label="{{ $texts['search'] }}">
        </div>

        <div class="mm-grid" role="list">
            <template x-for="entry in folders" :key="'folder-' + entry.id">
                <button type="button" class="mm-item mm-folder" role="listitem" x-on:click="open(entry.id)">
                    <span class="mm-visual">{{ \Filament\Support\generate_icon_html('heroicon-s-folder') }}</span>
                    <span class="mm-name" x-text="entry.name"></span>
                    <span class="mm-meta" x-text="count(entry)"></span>
                </button>
            </template>

            <template x-for="file in files" :key="'file-' + file.id">
                <button
                    type="button"
                    class="mm-item"
                    role="listitem"
                    x-bind:class="{ 'mm-on': isSelected(file.id) }"
                    x-bind:aria-pressed="isSelected(file.id)"
                    x-on:click="toggle(file.id)"
                >
                    <span class="mm-check" x-show="isSelected(file.id)" x-cloak>{{ \Filament\Support\generate_icon_html('heroicon-m-check') }}</span>
                    <span class="mm-visual">
                        <template x-if="file.thumbnail">
                            <img x-bind:src="file.thumbnail" alt="" loading="lazy">
                        </template>
                        <template x-if="! file.thumbnail">
                            <span>{{ \Filament\Support\generate_icon_html('heroicon-o-document') }}</span>
                        </template>
                    </span>
                    <span class="mm-name" x-text="file.name" x-bind:title="file.name"></span>
                </button>
            </template>
        </div>

        <p class="mm-meta" x-show="! search && here?.canAdd" x-cloak x-text="@js($texts['uploadHere']).replace(':folder', here?.name ?? '')"></p>
        <p class="mm-meta" x-show="! search && ! here?.canAdd" x-cloak>{{ $texts['uploadNowhere'] }}</p>

        <p class="mm-empty" x-show="folders.length === 0 && files.length === 0" x-cloak>{{ $texts['empty'] }}</p>

        <p class="mm-meta" x-show="selected.length > 0" x-cloak x-text="selected.length === 1 ? @js($texts['one']) : @js($texts['many']).replace(':count', selected.length)"></p>
    </div>
</x-dynamic-component>
