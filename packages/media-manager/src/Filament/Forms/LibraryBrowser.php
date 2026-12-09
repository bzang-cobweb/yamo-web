<?php

namespace Bza\MediaManager\Filament\Forms;

use Bza\MediaManager\MediaLibrary;
use Bza\MediaManager\Models\MediaFolder;
use Filament\Forms\Components\Field;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Picks files of the library by browsing its folders, like a file explorer:
 * breadcrumbs, folders, then the files as tiles to tick. Its state is the
 * list of the chosen media ids (one id at most when not multiple).
 *
 * Only the files the user may pick (MediaLibrary::pickable) are shown, and
 * only the folders that lead to some or that the user may add to. The open
 * folder is kept in a sibling "folder" field, for uploads. The tree is sent once with the field,
 * browsing and searching happen in the browser.
 */
class LibraryBrowser extends Field
{
    protected string $view = 'media-manager::forms.library-browser';

    protected bool $isMultiple = false;

    /** @var list<string> */
    protected array $acceptedTypes = [];

    /** The most files sent with the field. */
    public const LIMIT = 2000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);
    }

    public function multiple(bool $condition = true): static
    {
        $this->isMultiple = $condition;

        return $this;
    }

    public function isMultiple(): bool
    {
        return $this->isMultiple;
    }

    /**
     * @param  list<string>  $types  MIME types, "image/*" allowed; empty: any.
     */
    public function acceptedTypes(array $types): static
    {
        $this->acceptedTypes = $types;

        return $this;
    }

    /**
     * Where the open folder is kept: a sibling field named "folder", so that
     * the form knows where to upload.
     */
    public function getFolderStatePath(): string
    {
        return Str::beforeLast($this->getStatePath(), '.').'.folder';
    }

    /**
     * The folders leading to pickable files or open to new ones, and the
     * pickable files. "canAdd" tells where the user may upload.
     *
     * @return array{folders: list<array{id: int, parent: int|null, name: string, canAdd: bool}>, files: list<array{id: int, folder: int, name: string, thumbnail: string|null}>}
     */
    public function getLibrary(): array
    {
        $library = app(MediaLibrary::class);
        $files = $library->pickable(auth()->user(), $this->acceptedTypes, limit: self::LIMIT);
        $addable = array_flip($library->addableFolderIds(auth()->user()));
        $folders = MediaFolder::query()->orderBy('name')->get()->keyBy('id');

        // Keep the folders holding a file or open to new ones, and their parents.
        $kept = [];

        foreach ([...$files->pluck('model_id')->unique()->all(), ...array_keys($addable)] as $id) {
            for ($folder = $folders->get((int) $id); $folder !== null && ! isset($kept[$folder->id]); $folder = $folders->get((int) $folder->parent_id)) {
                $kept[$folder->id] = true;
            }
        }

        return [
            'folders' => $folders->filter(fn (MediaFolder $folder): bool => isset($kept[$folder->id]))
                ->map(fn (MediaFolder $folder): array => [
                    'id' => $folder->id,
                    'parent' => $folder->parent_id,
                    'name' => $folder->name,
                    'canAdd' => isset($addable[$folder->id]),
                ])
                ->values()
                ->all(),
            'files' => $files->map(fn (Media $file): array => [
                'id' => (int) $file->getKey(),
                'folder' => (int) $file->model_id,
                'name' => $file->file_name,
                'thumbnail' => $this->thumbnail($file),
            ])->values()->all(),
        ];
    }

    private function thumbnail(Media $file): ?string
    {
        if (! Str::startsWith((string) $file->mime_type, 'image/')) {
            return null;
        }

        try {
            return $file->getUrl();
        } catch (Throwable) {
            return null;
        }
    }
}
