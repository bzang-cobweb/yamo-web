<?php

namespace Bza\MediaManager;

use Bza\MediaManager\Models\MediaFolder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The folders and files of the manager. Rights are not checked here: the
 * caller asks MediaAccess first. Every refusal is a MediaManagerException
 * with a translated message.
 *
 * Names are unique within a folder, case-insensitively. Files and folders
 * can be duplicated; the media of the other models only into a folder. A file is renamed or
 * moved without touching its address: only its name, or the folder it
 * belongs to, changes.
 */
class MediaLibrary
{
    public function __construct(private readonly MediaAccess $access) {}

    /**
     * @return Collection<int, MediaFolder>
     */
    public function folders(?MediaFolder $parent): Collection
    {
        return MediaFolder::query()->where('parent_id', $parent?->getKey())->orderBy('name')->get();
    }

    /**
     * @return Builder<Media>
     */
    public function files(MediaFolder $folder): Builder
    {
        return $this->managedMedia()->where('model_id', $folder->getKey());
    }

    /**
     * The media of the manager, every folder included.
     *
     * @return Builder<Media>
     */
    public function managedMedia(): Builder
    {
        $model = config('media-library.media_model', Media::class);

        return $model::query()
            ->where('model_type', (new MediaFolder)->getMorphClass())
            ->where('collection_name', MediaFolder::collectionName());
    }

    /**
     * How many subfolders and files each folder holds.
     *
     * @param  list<int>  $folderIds
     * @return array<int, int> Folder id => number of items.
     */
    public function itemCounts(array $folderIds): array
    {
        if ($folderIds === []) {
            return [];
        }

        $counts = [];
        $subfolders = MediaFolder::query()->whereIn('parent_id', $folderIds)->toBase()->selectRaw('parent_id as id, count(*) as aggregate')->groupBy('parent_id')->get();
        $files = $this->managedMedia()->whereIn('model_id', $folderIds)->toBase()->selectRaw('model_id as id, count(*) as aggregate')->groupBy('model_id')->get();

        foreach ([...$subfolders, ...$files] as $row) {
            $counts[(int) $row->id] = ($counts[(int) $row->id] ?? 0) + (int) $row->aggregate;
        }

        return $counts;
    }

    public function isManaged(Media $media): bool
    {
        return $media->model_type === (new MediaFolder)->getMorphClass()
            && $media->collection_name === MediaFolder::collectionName();
    }

    public function folderOf(Media $media): ?MediaFolder
    {
        return $this->isManaged($media) ? MediaFolder::query()->find($media->model_id) : null;
    }

    public function createFolder(?MediaFolder $parent, string $name): MediaFolder
    {
        $name = $this->validName($name);
        $this->ensureFolderNameIsFree($parent?->getKey(), $name);

        return $this->changed(MediaFolder::query()->create(['parent_id' => $parent?->getKey(), 'name' => $name]));
    }

    /**
     * The folder at a path of names from the root ("Partners/Logos"), found
     * whatever the case, its missing parts created.
     */
    public function folderAtPath(string $path): MediaFolder
    {
        $folder = null;

        foreach (array_filter(array_map('trim', explode('/', $path)), fn (string $name): bool => $name !== '') as $name) {
            $folder = MediaFolder::query()
                ->where('parent_id', $folder?->getKey())
                ->where(DB::raw('lower(name)'), mb_strtolower($name))
                ->first() ?? $this->createFolder($folder, $name);
        }

        return $folder ?? throw MediaManagerException::because('name_required');
    }

    public function renameFolder(MediaFolder $folder, string $name): MediaFolder
    {
        $name = $this->validName($name);
        $this->ensureFolderNameIsFree($folder->parent_id, $name, except: (int) $folder->getKey());

        $folder->update(['name' => $name]);

        return $this->changed($folder);
    }

    public function moveFolder(MediaFolder $folder, ?MediaFolder $to): MediaFolder
    {
        foreach ($to?->ancestry() ?? [] as $ancestor) {
            if ($ancestor->is($folder)) {
                throw MediaManagerException::because('move_into_itself');
            }
        }

        $this->ensureFolderNameIsFree($to?->getKey(), $folder->name, except: (int) $folder->getKey());

        $folder->update(['parent_id' => $to?->getKey()]);

        return $this->changed($folder);
    }

    /**
     * Deletes an empty folder.
     */
    public function deleteFolder(MediaFolder $folder): void
    {
        if ($folder->children()->exists() || $this->files($folder)->exists()) {
            throw MediaManagerException::because('folder_not_empty');
        }

        $folder->delete();
        $this->access->flush();
    }

    /**
     * Adds a file to a folder. A name already taken gets a number: "plan-1.pdf".
     */
    public function upload(MediaFolder $folder, string $path, string $originalName): Media
    {
        $maxSize = $this->maxFileSize();

        if (is_file($path) && filesize($path) > $maxSize) {
            throw MediaManagerException::because('too_large', ['size' => Number::fileSize($maxSize)]);
        }

        return $this->addFile($folder, $path, $originalName);
    }

    /**
     * Copies a file, the manager's or another model's, into a folder. The copy
     * keeps the extension and the metadata; a name already taken gets a number.
     * The size limit does not apply: the file is already stored.
     */
    public function duplicateFile(Media $media, MediaFolder $to, ?string $name = null): Media
    {
        $extension = Str::lower(pathinfo($media->file_name, PATHINFO_EXTENSION));
        $base = filled($name) ? $this->validName((string) $name) : pathinfo($media->file_name, PATHINFO_FILENAME);

        if ($extension !== '' && Str::endsWith(Str::lower($base), '.'.$extension)) {
            $base = Str::beforeLast($base, '.');
        }

        $path = $this->copyToTemporaryFile($media);

        try {
            $copy = $this->addFile($to, $path, $base.($extension !== '' ? '.'.$extension : ''));
        } finally {
            @unlink($path);
        }

        // Only the metadata: the other custom properties belong to the source's model.
        if ($media->hasCustomProperty(MediaMetadata::PROPERTY)) {
            $copy->setCustomProperty(MediaMetadata::PROPERTY, $media->getCustomProperty(MediaMetadata::PROPERTY))->save();
        }

        return $copy;
    }

    /**
     * Copies a folder, its subfolders and their files, into another folder or
     * the root. The rights are not copied: the copy inherits its new parent's.
     * A name already taken gets a number: "Photos (1)".
     *
     * @param  (\Closure(MediaFolder): bool)|null  $include  Which subfolders to copy, with their files; all by default.
     */
    public function duplicateFolder(MediaFolder $folder, ?MediaFolder $to, ?string $name = null, ?\Closure $include = null): MediaFolder
    {
        foreach ($to?->ancestry() ?? [] as $ancestor) {
            if ($ancestor->is($folder)) {
                throw MediaManagerException::because('duplicate_into_itself');
            }
        }

        $base = filled($name) ? $this->validName((string) $name) : $folder->name;
        $name = $base;

        for ($i = 1; ! $this->folderNameIsFree($to?->getKey(), $name); $i++) {
            $name = $base.' ('.$i.')';
        }

        $copy = $this->createFolder($to, $name);

        foreach ($this->files($folder)->orderBy('id')->get() as $file) {
            $this->duplicateFile($file, $copy);
        }

        foreach ($this->folders($folder) as $child) {
            if ($include === null || $include($child)) {
                $this->duplicateFolder($child, $copy, include: $include);
            }
        }

        return $copy;
    }

    /**
     * Copies a media's file to a local temporary file, whatever its disk. The
     * caller deletes it.
     */
    public function copyToTemporaryFile(Media $media): string
    {
        $source = $media->stream();

        if (! is_resource($source)) {
            throw MediaManagerException::because('file_missing');
        }

        $path = tempnam(sys_get_temp_dir(), 'media-manager');
        $target = fopen($path, 'wb');
        stream_copy_to_stream($source, $target);
        fclose($target);
        fclose($source);

        return $path;
    }

    /**
     * The manager's files a user may pick to reuse elsewhere: in the folders
     * they may view and download, of the given MIME types ("image/*" allowed),
     * matching the search, by name.
     *
     * @param  list<string>  $mimeTypes  Empty: any type.
     * @return Collection<int, Media>
     */
    public function pickable(?Authenticatable $user, array $mimeTypes = [], ?string $search = null, int $limit = 50): Collection
    {
        return $this->pickableQuery($user, $mimeTypes, $search)->orderBy('file_name')->limit($limit)->get();
    }

    /**
     * The folders a user may add files to.
     *
     * @return list<int>
     */
    public function addableFolderIds(?Authenticatable $user): array
    {
        return MediaFolder::query()->pluck('id')
            ->filter(fn (int $id): bool => $this->access->allows($user, Ability::Create, Target::folder($id)))
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $mimeTypes
     * @return Builder<Media>
     */
    public function pickableQuery(?Authenticatable $user, array $mimeTypes = [], ?string $search = null): Builder
    {
        $folders = MediaFolder::query()->pluck('id')
            ->filter(fn (int $id): bool => $this->access->allows($user, Ability::View, Target::folder($id))
                && $this->access->allows($user, Ability::Download, Target::folder($id)))
            ->values()
            ->all();

        return $this->managedMedia()
            ->whereIn('model_id', $folders)
            ->when($mimeTypes !== [], fn (Builder $query) => $query->where(function (Builder $query) use ($mimeTypes): void {
                foreach ($mimeTypes as $type) {
                    str_ends_with($type, '/*')
                        ? $query->orWhere('mime_type', 'like', Str::beforeLast($type, '*').'%')
                        : $query->orWhere('mime_type', $type);
                }
            }))
            ->when(filled($search), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('file_name', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')));
    }

    private function addFile(MediaFolder $folder, string $path, string $originalName): Media
    {
        $extension = Str::lower(pathinfo($originalName, PATHINFO_EXTENSION));
        $base = $this->validName(pathinfo($originalName, PATHINFO_FILENAME) ?: 'file');
        $name = $base;

        for ($i = 1; ! $this->fileNameIsFree($folder, $this->fileName($name, $extension)); $i++) {
            $name = $base.'-'.$i;
        }

        $adder = $folder->addMedia($path)
            ->usingName($name)
            ->usingFileName($this->fileName($name, $extension));

        if (! is_uploaded_file($path)) {
            $adder->preservingOriginal();
        }

        return $adder->toMediaCollection(MediaFolder::collectionName());
    }

    /**
     * Renames a file, its extension kept.
     */
    public function renameFile(Media $media, string $name): Media
    {
        $this->ensureManaged($media);

        $extension = pathinfo($media->file_name, PATHINFO_EXTENSION);
        $name = $this->validName($extension !== '' && Str::endsWith(Str::lower($name), '.'.Str::lower($extension)) ? Str::beforeLast($name, '.') : $name);
        $fileName = $this->fileName($name, $extension);

        if (! $this->fileNameIsFree($this->folderOf($media), $fileName, except: (int) $media->getKey())) {
            throw MediaManagerException::because('name_taken', ['name' => $fileName]);
        }

        // The media library's observer renames the file on the disk.
        $media->name = $name;
        $media->file_name = $fileName;
        $media->save();

        return $media;
    }

    public function moveFile(Media $media, MediaFolder $to): Media
    {
        $this->ensureManaged($media);

        if (! $this->fileNameIsFree($to, $media->file_name, except: (int) $media->getKey())) {
            throw MediaManagerException::because('name_taken', ['name' => $media->file_name]);
        }

        // The path does not depend on the folder: the file stays where it is on the disk.
        $media->model_id = $to->getKey();
        $media->save();

        return $media;
    }

    public function deleteFile(Media $media): void
    {
        $this->ensureManaged($media);

        $media->delete();
    }

    public function maxFileSize(): int
    {
        return (int) (config('media-manager.max_file_size') ?? config('media-library.max_file_size', 10 * 1024 * 1024));
    }

    private function validName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw MediaManagerException::because('name_required');
        }

        if (in_array($name, ['.', '..'], true) || Str::contains($name, ['/', '\\', "\0"]) || mb_strlen($name) > 200) {
            throw MediaManagerException::because('name_invalid');
        }

        return $name;
    }

    private function fileName(string $name, string $extension): string
    {
        // Same sanitizing as the media library's FileAdder.
        $base = str_replace(['#', '/', '\\', ' '], '-', $name);

        return $extension === '' ? $base : $base.'.'.$extension;
    }

    private function ensureFolderNameIsFree(?int $parentId, string $name, ?int $except = null): void
    {
        if (! $this->folderNameIsFree($parentId, $name, $except)) {
            throw MediaManagerException::because('name_taken', ['name' => $name]);
        }
    }

    private function folderNameIsFree(?int $parentId, string $name, ?int $except = null): bool
    {
        return ! MediaFolder::query()
            ->where('parent_id', $parentId)
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except))
            ->where(DB::raw('lower(name)'), mb_strtolower($name))
            ->exists();
    }

    private function fileNameIsFree(?MediaFolder $folder, string $fileName, ?int $except = null): bool
    {
        if ($folder === null) {
            return true;
        }

        return ! $this->files($folder)
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except))
            ->where(DB::raw('lower(file_name)'), mb_strtolower($fileName))
            ->exists();
    }

    private function ensureManaged(Media $media): void
    {
        if (! $this->isManaged($media)) {
            throw MediaManagerException::because('read_only');
        }
    }

    private function changed(MediaFolder $folder): MediaFolder
    {
        $this->access->flush();

        return $folder;
    }
}
